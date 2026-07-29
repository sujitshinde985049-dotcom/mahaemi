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
use App\Models\Borrower;
use App\Services\PhonePe\WebhookVerifier;
use App\Services\PhonePe\ResponseMapper;
use App\Services\PhonePe\PhonePeConfig;
use App\Services\PhonePe\PhonePeTokenManager;
use App\Services\PhonePe\PhonePeClient;
use App\Services\PhonePe\SubscriptionService;
use App\Services\PhonePe\RedemptionService;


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

        // Decode Base64 'response' field if present (PhonePe standard)
        $decodedJson = null;
        if (isset($data['response']) && is_string($data['response'])) {
            $decodedBody = base64_decode($data['response']);
            $decodedJson = json_decode($decodedBody, true);
        }

        // Determine where type, event, and payload reside
        $eventType = 'UNKNOWN';
        $event = 'UNKNOWN';
        $payload = [];

        if ($decodedJson) {
            // Case A: Decoded JSON has a 'data' wrapper containing event info
            if (isset($decodedJson['data']) && is_array($decodedJson['data'])) {
                $inner = $decodedJson['data'];
                $eventType = $inner['type'] ?? ($decodedJson['type'] ?? 'UNKNOWN');
                $event = $inner['event'] ?? ($decodedJson['event'] ?? 'UNKNOWN');
                $payload = $inner['payload'] ?? $inner;
            } else {
                // Case B: Decoded JSON has event info at root level
                $eventType = $decodedJson['type'] ?? 'UNKNOWN';
                $event = $decodedJson['event'] ?? 'UNKNOWN';
                $payload = $decodedJson['payload'] ?? $decodedJson;
            }
        } else {
            // Case C: Fallback to root level of raw body (for test mocks/direct payloads)
            $eventType = $data['type'] ?? 'UNKNOWN';
            $event = $data['event'] ?? 'UNKNOWN';
            $payload = $data['payload'] ?? $data;
        }

        WebhookLog::update($logId, ['event_type' => $event !== 'UNKNOWN' ? $event : $eventType]);

        // 3. Idempotency Check (Duplicate webhook check)
        WebhookLog::update($logId, ['parsed_data' => json_encode($payload)]);

        $msgId = $payload['messageId'] ?? ($decodedJson['messageId'] ?? ($data['messageId'] ?? null));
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
            // $payload is already extracted from the base64 response above

            $isSubscriptionEvent = in_array($event, [
                'checkout.order.completed',
                'checkout.order.failed',
                'subscription.paused',
                'subscription.unpaused',
                'subscription.revoked',
                'subscription.cancelled'
            ]) || $eventType === 'SUBSCRIPTION_STATUS_CHANGED';

            $isRedemptionEvent = in_array($event, [
                'subscription.redemption.order.completed',
                'subscription.redemption.order.failed',
                'subscription.redemption.transaction.completed',
                'subscription.redemption.transaction.failed'
            ]) || in_array($eventType, ['REDEMPTION_STATUS_CHANGED', 'PAYMENT_STATUS_CHANGED']);

            if ($isSubscriptionEvent) {
                $this->processSubscriptionWebhook($payload, $logId);
            } elseif ($isRedemptionEvent) {
                $this->processRedemptionWebhook($payload, $logId);
            } else {
                Logger::log('warning', "Unknown webhook event: event={$event}, type={$eventType}");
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
     * Check current status of a mandate setup order (GET)
     * Frontend polls this to display correct success/failure/pending state.
     */
    public function checkSetupStatus(): void
    {
        $merchantSubId = trim($_GET['merchantSubscriptionId'] ?? '');
        $merchantOrderId = trim($_GET['merchantOrderId'] ?? '');

        if ($merchantSubId === '') {
            $this->json(['error' => 'Missing merchantSubscriptionId'], 400);
            return;
        }

        // 1. Fetch mandate from DB
        $mandate = Mandate::queryOne(
            "SELECT * FROM mandates WHERE merchant_subscription_id = :id LIMIT 1",
            [':id' => $merchantSubId]
        );

        if (!$mandate) {
            $this->json(['error' => 'Mandate not found'], 404);
            return;
        }

        $societyId = (int)$mandate['society_id'];

        // If the mandate is already in a final state, return immediately to save API calls
        if (in_array($mandate['status'], ['ACTIVE', 'FAILED', 'DECLINED', 'REVOKED', 'CANCELLED', 'EXPIRED'])) {
            $this->json([
                'status' => $mandate['status'],
                'failure_reason' => $mandate['failure_reason']
            ]);
            return;
        }

        // 2. Query status from PhonePe
        $config = new PhonePeConfig();
        $tokenManager = new PhonePeTokenManager($config);
        $client = new PhonePeClient($config, $tokenManager);
        $redemptionService = new RedemptionService($client, $config);

        // Fetch society configuration to get PhonePe merchant ID
        $society = \App\Models\Society::findById($societyId);
        $societyMerchantId = $society['phonepe_merchant_id'] ?? null;

        $targetOrderId = $merchantOrderId !== '' ? $merchantOrderId : ("SETUP_" . $merchantSubId);

        try {
            $result = $redemptionService->getStatus($targetOrderId, $societyMerchantId, $societyId);

            if ($result['success']) {
                $phonepeState = $result['status']; // e.g. COMPLETED, SUCCESS, FAILED, PENDING
                
                $oldStatus = $mandate['status'];
                $newStatus = $oldStatus;

                if (in_array(strtoupper($phonepeState), ['COMPLETED', 'SUCCESS'])) {
                    // Update mandate to ACTIVE
                    $newStatus = 'ACTIVE';
                } elseif (in_array(strtoupper($phonepeState), ['FAILED', 'TIMED_OUT'])) {
                    $newStatus = 'FAILED';
                }

                if ($oldStatus !== $newStatus) {
                    Mandate::update((int)$mandate['id'], [
                        'status' => $newStatus,
                        'status_last_checked' => date('Y-m-d H:i:s'),
                        'failure_reason' => $result['failure_reason'] ?? null
                    ]);

                    // Add Event Log
                    MandateEvent::create([
                        'mandate_id' => $mandate['id'],
                        'event_type' => 'ORDER_STATUS_POLL_CHANGED',
                        'old_status' => $oldStatus,
                        'new_status' => $newStatus,
                        'event_data' => json_encode($result['raw_data'] ?? []),
                        'source' => 'status_poll'
                    ]);

                    // Generate in-app notifications
                    $loan = Loan::find((int)$mandate['loan_id']);
                    $borrower = Borrower::find((int)$mandate['borrower_id']);
                    $loanAcc = $loan ? $loan['loan_account_number'] : '#';
                    $borrowerName = $borrower ? $borrower['full_name'] : 'Borrower';

                    $title = "";
                    $message = "";
                    $type = "info";

                    if ($newStatus === 'ACTIVE') {
                        $title = "AutoPay Mandate Activated";
                        $message = "AutoPay mandate for {$borrowerName} (Loan Account: {$loanAcc}) was successfully activated on PhonePe via status check.";
                        $type = "success";
                    } elseif ($newStatus === 'FAILED') {
                        $title = "AutoPay Mandate Failed";
                        $message = "AutoPay mandate registration for {$borrowerName} (Loan Account: {$loanAcc}) failed on PhonePe. Reason: " . ($result['failure_reason'] ?? 'Transaction failed');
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

                $this->json([
                    'status' => $newStatus,
                    'failure_reason' => $result['failure_reason'] ?? null
                ]);
                return;
            }

            // If API status check failed, return current local database status
            $this->json([
                'status' => $mandate['status'],
                'failure_reason' => $result['message'] ?? 'API Status check failure'
            ]);

        } catch (\Exception $e) {
            Logger::log('error', "Exception in checkSetupStatus: " . $e->getMessage());
            $this->json([
                'status' => $mandate['status'],
                'failure_reason' => $e->getMessage()
            ]);
        }
    }

    /**
     * Process subscription status callback
     */
    private function processSubscriptionWebhook(array $payload, int $logId): void
    {
        $merchantSubId = $payload['merchantSubscriptionId'] ?? ($payload['paymentFlow']['merchantSubscriptionId'] ?? null);
        $state = $payload['status'] ?? ($payload['state'] ?? null);
        $subscriptionId = $payload['subscriptionId'] ?? ($payload['paymentFlow']['subscriptionId'] ?? null);

        if (!$merchantSubId || !$state) {
            throw new \Exception("Missing subscription parameters (merchantSubscriptionId or state/status).");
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
            'phonepe_subscription_id' => $subscriptionId ?? $mandate['phonepe_subscription_id'],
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
        $merchantTxnId = $payload['merchantTransactionId'] ?? ($payload['merchantOrderId'] ?? null);
        $state = $payload['status'] ?? ($payload['state'] ?? null);

        if (!$merchantTxnId || !$state) {
            throw new \Exception("Missing redemption parameters (merchantTransactionId/merchantOrderId or state/status).");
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
            'phonepe_transaction_id' => $payload['transactionId'] ?? ($payload['phonepeTransactionId'] ?? null),
            'payment_state' => $state,
            'phonepe_response_code' => $payload['responseCode'] ?? ($payload['code'] ?? 'SUCCESS'),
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
