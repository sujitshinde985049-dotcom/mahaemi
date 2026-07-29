<?php
/**
 * Daily EMI Processor Cron
 * Run daily at 6:00 AM IST:
 * 1. Find EMIs due in 2 days and send Pre-Notifications to PhonePe.
 * 2. Find EMIs due today and trigger execute redemptions.
 */

// Define CLI environment setup
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');

require_once APP_PATH . '/Core/App.php';

// Initialize bootstrap (connects DB and loads env)
$app = new \App\Core\App();
$app->boot();

use App\Models\EmiSchedule;
use App\Models\PaymentTransaction;
use App\Models\PaymentAttempt;
use App\Models\Loan;
use App\Models\Society;
use App\Services\PhonePe\PhonePeConfig;
use App\Services\PhonePe\PhonePeTokenManager;
use App\Services\PhonePe\PhonePeClient;
use App\Services\PhonePe\RedemptionService;
use App\Services\PhonePe\ResponseMapper;
use App\Core\Logger;

Logger::log('info', "daily_emi_processor.php started.");

$config = new PhonePeConfig();
$tokenManager = new PhonePeTokenManager($config);
$client = new PhonePeClient($config, $tokenManager);
$redemptionService = new RedemptionService($client, $config);

$notifyDaysBefore = (int)env('EMI_NOTIFY_DAYS_BEFORE', 2);
$today = date('Y-m-d');

// =========================================================================
// PART 1: PRE-NOTIFY REDEMPTIONS (Due in N Days)
// =========================================================================
$dueNotifyList = EmiSchedule::getDueForNotify($notifyDaysBefore);
Logger::log('info', "Found " . count($dueNotifyList) . " EMIs due for pre-notification in {$notifyDaysBefore} days.");

foreach ($dueNotifyList as $emi) {
    $societyId = (int)$emi['society_id'];
    $society = Society::findById($societyId);
    $societyMerchantId = $society['phonepe_merchant_id'] ?? null;

    $timestamp = time();
    $merchantTxnId = "MCTXN_{$societyId}_{$emi['loan_id']}_{$emi['id']}_{$timestamp}_1";

    // Create Payment Transaction in notify_pending
    $txnId = PaymentTransaction::create([
        'society_id' => $societyId,
        'loan_id' => $emi['loan_id'],
        'borrower_id' => $emi['borrower_id'],
        'emi_schedule_id' => $emi['id'],
        'mandate_id' => $emi['mandate_id'],
        'merchant_transaction_id' => $merchantTxnId,
        'amount' => $emi['total_due'],
        'amount_paise' => (int)round($emi['total_due'] * 100),
        'status' => 'notify_pending',
        'attempt_count' => 1
    ]);

    try {
        $attemptId = PaymentAttempt::create([
            'payment_transaction_id' => $txnId,
            'attempt_number' => 1,
            'action' => 'notify',
            'created_at' => date('Y-m-d H:i:s')
        ]);

        $result = $redemptionService->notify([
            'merchant_subscription_id' => $emi['merchant_subscription_id'],
            'merchant_transaction_id' => $merchantTxnId,
            'amount' => $emi['total_due'],
            'auto_debit' => $config->isAutoDebitEnabled()
        ], $societyMerchantId, $societyId);

        if ($result['success']) {
            // Update Transaction
            PaymentTransaction::update($txnId, [
                'status' => 'notify_sent',
                'notify_sent_at' => date('Y-m-d H:i:s')
            ]);

            PaymentAttempt::update($attemptId, [
                'response_payload' => json_encode($result['data']),
                'is_success' => 1
            ]);

            // Update EMI schedule
            EmiSchedule::update((int)$emi['id'], [
                'status' => 'notified',
                'payment_transaction_id' => $txnId,
                'notify_sent_at' => date('Y-m-d H:i:s')
            ]);

            Logger::log('info', "Sent AutoPay Pre-Notification for EMI ID: {$emi['id']}. MerchantTxnId: {$merchantTxnId}", ['society_id' => $societyId]);
        } else {
            PaymentTransaction::update($txnId, [
                'status' => 'notify_failed',
                'failure_reason' => $result['message'],
                'phonepe_response_code' => $result['code'] ?? 'NOTIFY_FAILURE'
            ]);

            PaymentAttempt::update($attemptId, [
                'response_payload' => json_encode($result),
                'is_success' => 0,
                'error_message' => $result['message']
            ]);

            EmiSchedule::update((int)$emi['id'], [
                'remarks' => 'Pre-Notification call failed: ' . $result['message']
            ]);

            Logger::log('error', "Failed to send pre-notification for EMI ID: {$emi['id']}. Error: {$result['message']}", ['society_id' => $societyId]);
        }
    } catch (\Exception $e) {
        Logger::log('error', "Exception during pre-notification of EMI ID: {$emi['id']}. Message: " . $e->getMessage());
    }
}

// =========================================================================
// PART 2: EXECUTE DEBIT REDEMPTIONS (Due Today)
// =========================================================================
$dueExecuteList = EmiSchedule::getDueForExecution();
Logger::log('info', "Found " . count($dueExecuteList) . " EMIs ready for execution today.");

foreach ($dueExecuteList as $emi) {
    $societyId = (int)$emi['society_id'];
    $society = Society::findById($societyId);
    $societyMerchantId = $society['phonepe_merchant_id'] ?? null;

    $txnId = (int)$emi['payment_transaction_id'];
    $txn = PaymentTransaction::find($txnId);
    $merchantTxnId = $txn['merchant_transaction_id'];

    if ($config->isAutoDebitEnabled()) {
        Logger::log('info', "Skipping manual execute for EMI ID: {$emi['id']} because auto debit is enabled (PhonePe auto-executes after 24h).");
        continue;
    }

    try {
        $attemptId = PaymentAttempt::create([
            'payment_transaction_id' => $txnId,
            'attempt_number' => 1,
            'action' => 'execute',
            'created_at' => date('Y-m-d H:i:s')
        ]);

        // Mark as execution initiated in schedule
        EmiSchedule::update((int)$emi['id'], [
            'status' => 'collection_initiated',
            'collection_attempted_at' => date('Y-m-d H:i:s')
        ]);

        PaymentTransaction::update($txnId, [
            'status' => 'execute_sent',
            'execute_sent_at' => date('Y-m-d H:i:s')
        ]);

        // Call PhonePe Execute Redemption
        $result = $redemptionService->execute([
            'merchant_subscription_id' => $emi['merchant_subscription_id'],
            'merchant_transaction_id' => $merchantTxnId,
            'amount' => $emi['total_due']
        ], $societyMerchantId, $societyId);

        if ($result['success']) {
            $resData = $result['data'];
            $state = $resData['data']['state'] ?? 'PROCESSING';
            $mappedTxnStatus = ResponseMapper::mapPaymentStatus($state);
            $mappedEmiStatus = ResponseMapper::mapEmiScheduleStatus($state);

            PaymentTransaction::update($txnId, [
                'status' => $mappedTxnStatus,
                'phonepe_transaction_id' => $resData['data']['transactionId'] ?? null,
                'payment_state' => $state,
                'phonepe_response_code' => $resData['code'] ?? 'SUCCESS',
                'completed_at' => $mappedTxnStatus === 'success' ? date('Y-m-d H:i:s') : null
            ]);

            PaymentAttempt::update($attemptId, [
                'response_payload' => json_encode($resData),
                'is_success' => 1,
                'phonepe_response_code' => $resData['code'] ?? 'SUCCESS'
            ]);

            EmiSchedule::update((int)$emi['id'], [
                'status' => $mappedEmiStatus,
                'paid_amount' => $mappedTxnStatus === 'success' ? $emi['total_due'] : 0.00,
                'paid_at' => $mappedTxnStatus === 'success' ? date('Y-m-d H:i:s') : null
            ]);

            if ($mappedTxnStatus === 'success') {
                $loan = Loan::find((int)$emi['loan_id']);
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

                Loan::update((int)$emi['loan_id'], $loanUpdate);
            }

            Logger::log('info', "Executed AutoPay Redemption for EMI ID: {$emi['id']}. PhonePe state: {$state}.", ['society_id' => $societyId]);
        } else {
            PaymentTransaction::update($txnId, [
                'status' => 'failed',
                'failure_reason' => $result['message'],
                'phonepe_response_code' => $result['code'] ?? 'EXECUTE_FAILURE'
            ]);

            PaymentAttempt::update($attemptId, [
                'response_payload' => json_encode($result),
                'is_success' => 0,
                'error_message' => $result['message']
            ]);

            EmiSchedule::update((int)$emi['id'], [
                'status' => 'failed',
                'remarks' => 'Execute redemption failed: ' . $result['message']
            ]);

            Logger::log('error', "Failed to execute redemption for EMI ID: {$emi['id']}. Error: {$result['message']}", ['society_id' => $societyId]);
        }
    } catch (\Exception $e) {
        Logger::log('error', "Exception during redemption execution of EMI ID: {$emi['id']}. Message: " . $e->getMessage());
    }
}

Logger::log('info', "daily_emi_processor.php finished.");
