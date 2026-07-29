<?php
/**
 * Reconciliation / Transaction Status Sync Cron
 * Run every 6 hours:
 * 1. Find all transactions in 'processing' or 'execute_sent' status.
 * 2. Query PhonePe status API and update records.
 * 3. Handle successful payouts and update loan ledgers.
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');

require_once APP_PATH . '/Core/App.php';

$app = new \App\Core\App();
$app->boot();

use App\Models\PaymentTransaction;
use App\Models\PaymentAttempt;
use App\Models\EmiSchedule;
use App\Models\Loan;
use App\Models\Society;
use App\Services\PhonePe\PhonePeConfig;
use App\Services\PhonePe\PhonePeTokenManager;
use App\Services\PhonePe\PhonePeClient;
use App\Services\PhonePe\RedemptionService;
use App\Services\PhonePe\ResponseMapper;
use App\Core\Logger;

Logger::log('info', "reconciliation.php started.");

$config = new PhonePeConfig();
$tokenManager = new PhonePeTokenManager($config);
$client = new PhonePeClient($config, $tokenManager);
$redemptionService = new RedemptionService($client, $config);

// Query processing, execute_sent, or notify_sent transactions created in the last 48 hours
$stmt = \App\Core\App::db()->prepare("
    SELECT * FROM payment_transactions 
    WHERE status IN ('processing', 'execute_sent', 'notify_sent')
      AND created_at >= DATE_SUB(NOW(), INTERVAL 48 HOUR)
");
$stmt->execute();
$transactions = $stmt->fetchAll();

Logger::log('info', "Found " . count($transactions) . " pending transactions for status query.");

foreach ($transactions as $txn) {
    $societyId = (int)$txn['society_id'];
    $society = Society::findById($societyId);
    $societyMerchantId = $society['phonepe_merchant_id'] ?? null;
    $txnId = (int)$txn['id'];

    try {
        $attemptId = PaymentAttempt::create([
            'payment_transaction_id' => $txnId,
            'attempt_number' => (int)$txn['attempt_count'],
            'action' => 'status_check',
            'created_at' => date('Y-m-d H:i:s')
        ]);

        $result = $redemptionService->getStatus($txn['merchant_transaction_id'], $societyMerchantId, $societyId);

        if (!$result['success']) {
            Logger::log('error', "Failed to poll status for Transaction ID: {$txnId}. Error: {$result['message']}");
            continue;
        }

        $state = $result['status'];
        $newTxnStatus = ResponseMapper::mapPaymentStatus($state);
        $newEmiStatus = ResponseMapper::mapEmiScheduleStatus($state);
        $oldTxnStatus = $txn['status'];

        // Update Payment Transaction
        PaymentTransaction::update($txnId, [
            'status' => $newTxnStatus,
            'phonepe_transaction_id' => $result['phonepe_transaction_id'],
            'payment_state' => $state,
            'phonepe_response_code' => $result['response_code'] ?? 'SUCCESS',
            'failure_reason' => $result['failure_reason'],
            'completed_at' => in_array($newTxnStatus, ['success', 'failed']) ? date('Y-m-d H:i:s') : null
        ]);

        // Update Attempt log
        PaymentAttempt::update($attemptId, [
            'response_payload' => json_encode($result['raw_data']),
            'is_success' => 1,
            'phonepe_response_code' => $result['response_code'] ?? 'SUCCESS'
        ]);

        // Update EMI Schedule
        EmiSchedule::update((int)$txn['emi_schedule_id'], [
            'status' => $newEmiStatus,
            'paid_amount' => $newTxnStatus === 'success' ? $txn['amount'] : 0.00,
            'paid_at' => $newTxnStatus === 'success' ? date('Y-m-d H:i:s') : null,
            'remarks' => $newTxnStatus === 'success' 
                ? "Paid via PhonePe. Polled: {$txn['merchant_transaction_id']}" 
                : "Debit failed. Polled code: {$result['response_code']}. Reason: {$result['failure_reason']}"
        ]);

        // If transaction completed successfully, update Loan Outstanding
        if ($oldTxnStatus !== 'success' && $newTxnStatus === 'success') {
            $loan = Loan::find((int)$txn['loan_id']);
            $emi = EmiSchedule::find((int)$txn['emi_schedule_id']);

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

            Logger::log('info', "Reconciliation SUCCESS: Transaction {$txn['merchant_transaction_id']} succeeded. Loan outstanding reduced.", ['society_id' => $societyId]);
        } elseif ($oldTxnStatus !== 'failed' && $newTxnStatus === 'failed') {
            Logger::log('warning', "Reconciliation FAILED: Transaction {$txn['merchant_transaction_id']} declined: {$result['failure_reason']}", ['society_id' => $societyId]);
        }

    } catch (\Exception $e) {
        Logger::log('error', "Exception during reconciliation of Transaction ID: {$txnId}. Message: " . $e->getMessage());
    }
}

Logger::log('info', "reconciliation.php finished.");
