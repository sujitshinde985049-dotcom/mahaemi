<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Models\WebhookLog;
use App\Models\Mandate;
use App\Models\MandateEvent;
use App\Models\PaymentTransaction;
use App\Models\PaymentAttempt;
use App\Models\EmiSchedule;
use App\Models\Loan;
use App\Models\Notification;
use App\Services\PhonePe\WebhookVerifier;
use App\Services\PhonePe\ResponseMapper;

class WebhookController extends Controller
{
    private WebhookVerifier $verifier;

    public function __construct()
    {
        $this->verifier = new WebhookVerifier();
    }

    /**
     * Handle incoming PhonePe webhook callbacks (POST)
     */
    public function handlePhonePe(): void
    {
        $rawBody = file_get_contents('php://input');
        $headers = getallheaders();
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        // 1. Log webhook raw data
        $logId = WebhookLog::create([
            'raw_headers' => json_encode($headers),
            'raw_body' => $rawBody,
            'ip_address' => $ipAddress,
            'processing_status' => 'received'
        ]);

        // 2. Signature authentication check
        if (!$this->verifier->validate($headers, $rawBody)) {
            WebhookLog::update($logId, [
                'processing_status' => 'failed',
                'error_message' => 'Unauthorized signature or basic auth failure'
            ]);
            $this->json(['error' => 'Unauthorized'], 401);
        }

        WebhookLog::update($logId, ['signature_valid' => 1]);

        $data = json_decode($rawBody, true);
        if (!$data) {
            WebhookLog::update($logId, [
                'processing_status' => 'failed',
                'error_message' => 'Invalid JSON body'
            ]);
            $this->json(['error' => 'Invalid JSON'], 400);
        }

        $eventType = $data['type'] ?? 'UNKNOWN';
        WebhookLog::update($logId, ['event_type' => $eventType]);

        // 3. Idempotency Check (Duplicate webhook check)
        $parsedData = $data['payload'] ?? [];
        WebhookLog::update($logId, ['parsed_data' => json_encode($parsedData)]);

        $msgId = $data['messageId'] ?? null;
        if ($msgId) {
            $duplicate = WebhookLog::queryOne(
                "SELECT id FROM webhook_logs WHERE id != :id AND JSON_EXTRACT(parsed_data, '$.messageId') = :msgId AND processing_status = 'processed' LIMIT 1",
                [':id' => $logId, ':msgId' => $msgId]
            );
            if ($duplicate) {
                WebhookLog::update($logId, ['processing_status' => 'duplicate']);
                $this->json(['status' => 'ALREADY_PROCESSED']);
            }
        }

        // 4. Process Callback Payload
        try {
            $payload = $data['payload'] ?? [];

            switch ($eventType) {
                case 'SUBSCRIPTION_STATUS_CHANGED':
                    $this->processSubscriptionWebhook($payload, $logId);
                    break;

                case 'REDEMPTION_STATUS_CHANGED':
                case 'PAYMENT_STATUS_CHANGED':
                    $this->processRedemptionWebhook($payload, $logId);
                    break;

                default:
                    Logger::log('warning', "Unknown webhook event type received: {$eventType}");
                    WebhookLog::update($logId, ['processing_status' => 'ignored']);
            }

            WebhookLog::update($logId, ['processing_status' => 'processed']);
            $this->json(['status' => 'OK']);

        } catch (\Exception $e) {
            Logger::log('error', "Exception in webhook handler: " . $e->getMessage() . " RawBody: " . $rawBody);
            WebhookLog::update($logId, [
                'processing_status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            $this->json(['error' => 'Handler processing failure'], 500);
        }
    }

    /**
     * Handle redirect from PhonePe Standard Checkout (GET)
     * Public borrower-facing redirect URL.
     */
    public function mandateRedirect(): void
    {
        // View-only public layout
        $this->viewOnly('webhook.redirect', [
            'title' => 'Mandate Verification - Mahacred'
        ]);
    }

    /**
     * Process subscription status callback
     */
    private function processSubscriptionWebhook(array $payload, int $logId): void
    {
        $merchantSubId = $payload['merchantSubscriptionId'] ?? null;
        $state = $payload['status'] ?? null;

        if (!$merchantSubId || !$state) {
            throw new \Exception("Missing subscription parameters (merchantSubscriptionId or status).");
        }

        // Fetch mandate
        $mandate = Mandate::queryOne(
            "SELECT * FROM mandates WHERE merchant_subscription_id = :id LIMIT 1",
            [':id' => $merchantSubId]
        );

        if (!$mandate) {
            throw new \Exception("Mandate not found in database for merchantSubscriptionId: {$merchantSubId}");
        }

        $societyId = (int)$mandate['society_id'];
        WebhookLog::update($logId, ['society_id' => $societyId]);

        $oldStatus = $mandate['status'];
        $newStatus = ResponseMapper::mapSubscriptionStatus($state);

        // Update Mandate
        Mandate::update((int)$mandate['id'], [
            'status' => $newStatus,
            'phonepe_subscription_id' => $payload['subscriptionId'] ?? $mandate['phonepe_subscription_id'],
            'callback_received' => 1,
            'failure_reason' => $payload['failureReason'] ?? null,
            'status_last_checked' => date('Y-m-d H:i:s')
        ]);

        // Add event
        MandateEvent::create([
            'mandate_id' => $mandate['id'],
            'event_type' => 'WEBHOOK_STATUS_CHANGED',
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'event_data' => json_encode($payload),
            'source' => 'webhook'
        ]);

        // Generate in-app notification if status changed
        if ($oldStatus !== $newStatus) {
            $loan = Loan::find((int)$mandate['loan_id']);
            $borrower = Borrower::find((int)$mandate['borrower_id']);
            $loanAcc = $loan ? $loan['loan_account_number'] : '#';
            $borrowerName = $borrower ? $borrower['full_name'] : 'Borrower';

            $title = "";
            $message = "";
            $type = "info";

            if ($newStatus === 'ACTIVE') {
                $title = "AutoPay Mandate Activated";
                $message = "AutoPay mandate for {$borrowerName} (Loan Account: {$loanAcc}) was successfully activated on PhonePe.";
                $type = "success";
            } elseif (in_array($newStatus, ['FAILED', 'DECLINED', 'REVOKED'])) {
                $title = "AutoPay Mandate Failed/Cancelled";
                $message = "AutoPay mandate registration for {$borrowerName} (Loan Account: {$loanAcc}) state became: {$newStatus}." . 
                           ($payload['failureReason'] ?? '');
                $type = "error";
            }

            if ($title) {
                Notification::create([
                    'society_id' => $societyId,
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'link' => 'mandates/' . $mandate['id']
                ]);
            }
        }

        Logger::log('info', "Subscription webhook processed: {$merchantSubId} is now {$newStatus}", ['society_id' => $societyId]);
    }

    /**
     * Process transaction status callback
     */
    private function processRedemptionWebhook(array $payload, int $logId): void
    {
        $merchantTxnId = $payload['merchantTransactionId'] ?? null;
        $state = $payload['status'] ?? $payload['state'] ?? null;

        if (!$merchantTxnId || !$state) {
            throw new \Exception("Missing redemption parameters (merchantTransactionId or status).");
        }

        // Fetch transaction
        $txn = PaymentTransaction::queryOne(
            "SELECT * FROM payment_transactions WHERE merchant_transaction_id = :id LIMIT 1",
            [':id' => $merchantTxnId]
        );

        if (!$txn) {
            throw new \Exception("Payment transaction not found in database: {$merchantTxnId}");
        }

        $societyId = (int)$txn['society_id'];
        WebhookLog::update($logId, ['society_id' => $societyId]);

        $oldTxnStatus = $txn['status'];
        $newTxnStatus = ResponseMapper::mapPaymentStatus($state);
        $newEmiStatus = ResponseMapper::mapEmiScheduleStatus($state);

        // Update Payment Transaction
        PaymentTransaction::update((int)$txn['id'], [
            'status' => $newTxnStatus,
            'phonepe_transaction_id' => $payload['transactionId'] ?? null,
            'payment_state' => $state,
            'phonepe_response_code' => $payload['responseCode'] ?? 'SUCCESS',
            'failure_reason' => $payload['failureReason'] ?? null,
            'completed_at' => in_array($newTxnStatus, ['success', 'failed']) ? date('Y-m-d H:i:s') : null
        ]);

        // Add Attempt log
        PaymentAttempt::create([
            'payment_transaction_id' => $txn['id'],
            'attempt_number' => (int)$txn['attempt_count'],
            'action' => 'status_check',
            'response_payload' => json_encode($payload),
            'phonepe_response_code' => $payload['responseCode'] ?? null,
            'is_success' => $newTxnStatus === 'success' ? 1 : 0,
            'error_message' => $payload['failureReason'] ?? null
        ]);

        // Update EMI Schedule Status
        EmiSchedule::update((int)$txn['emi_schedule_id'], [
            'status' => $newEmiStatus,
            'paid_amount' => $newTxnStatus === 'success' ? $txn['amount'] : 0.00,
            'paid_at' => $newTxnStatus === 'success' ? date('Y-m-d H:i:s') : null,
            'remarks' => $newTxnStatus === 'success' ? "Paid via PhonePe. Txn: {$merchantTxnId}" : "Debit failed. Code: {$payload['responseCode']}. Reason: " . ($payload['failureReason'] ?? '')
        ]);

        // If transaction completed successfully, update Loan Outstanding
        if ($oldTxnStatus !== 'success' && $newTxnStatus === 'success') {
            $loan = Loan::find((int)$txn['loan_id']);
            $emi = EmiSchedule::find((int)$txn['emi_schedule_id']);
            $borrower = Borrower::find((int)$txn['borrower_id']);

            $newOutstanding = max(0, (float)$loan['outstanding_amount'] - (float)$emi['emi_amount']);
            $newPaidInst = (int)$loan['paid_installments'] + 1;
            $newPendingInst = max(0, (int)$loan['total_installments'] - $newPaidInst);

            $loanUpdate = [
                'outstanding_amount' => $newOutstanding,
                'paid_installments' => $newPaidInst,
                'pending_installments' => $newPendingInst
            ];

            if ($newPendingInst === 0) {
                $loanUpdate['status'] = 'closed';
            }

            Loan::update((int)$txn['loan_id'], $loanUpdate);

            // Notify admin
            Notification::create([
                'society_id' => $societyId,
                'type' => 'success',
                'title' => 'EMI Payment Collected',
                'message' => "Successfully collected EMI installment #{$emi['installment_number']} (₹{$txn['amount']}) from {$borrower['full_name']} for Loan Account {$loan['loan_account_number']}.",
                'link' => 'loans/' . $loan['id']
            ]);

            Logger::log('info', "Redemption successful: Transaction {$merchantTxnId} completed. Loan {$loan['loan_account_number']} balance reduced.", ['society_id' => $societyId]);
        } 
        
        // If failed
        elseif ($oldTxnStatus !== 'failed' && $newTxnStatus === 'failed') {
            $loan = Loan::find((int)$txn['loan_id']);
            $borrower = Borrower::find((int)$txn['borrower_id']);
            $emi = EmiSchedule::find((int)$txn['emi_schedule_id']);

            Notification::create([
                'society_id' => $societyId,
                'type' => 'error',
                'title' => 'EMI Collection Failed',
                'message' => "Failed to collect EMI installment #{$emi['installment_number']} (₹{$txn['amount']}) from {$borrower['full_name']} (Loan Account: {$loan['loan_account_number']}). Reason: " . ($payload['failureReason'] ?? 'Unknown'),
                'link' => 'loans/' . $loan['id']
            ]);

            Logger::log('warning', "Redemption failed: Transaction {$merchantTxnId} declined. Reason: " . ($payload['failureReason'] ?? 'Unknown'), ['society_id' => $societyId]);
        }
    }
}
