<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Logger;
use App\Models\EmiSchedule;
use App\Models\Loan;
use App\Models\Mandate;
use App\Models\PaymentTransaction;
use App\Models\PaymentAttempt;
use App\Models\Society;
use App\Services\PhonePe\PhonePeConfig;
use App\Services\PhonePe\PhonePeTokenManager;
use App\Services\PhonePe\PhonePeClient;
use App\Services\PhonePe\RedemptionService;
use App\Services\PhonePe\ResponseMapper;
use App\Services\PhonePe\RefundService;

class CollectionController extends Controller
{
    private RedemptionService $redemptionService;

    public function __construct()
    {
        $this->requireAuth();
        
        $config = new PhonePeConfig();
        $tokenManager = new PhonePeTokenManager($config);
        $client = new PhonePeClient($config, $tokenManager);
        $this->redemptionService = new RedemptionService($client, $config);
    }

    /**
     * View all transactions / collections history
     */
    public function index(): void
    {
        $search = trim($this->query('search', ''));
        $status = trim($this->query('status', ''));
        $societyId = $this->getSocietyId();

        $db = \App\Core\App::db();
        
        $sql = "SELECT pt.*, b.full_name as borrower_name, l.loan_account_number, e.installment_number 
                FROM payment_transactions pt
                JOIN borrowers b ON pt.borrower_id = b.id
                JOIN loans l ON pt.loan_id = l.id
                JOIN emi_schedules e ON pt.emi_schedule_id = e.id
                WHERE pt.society_id = :society_id";
        
        $params = [':society_id' => $societyId];

        if ($search !== '') {
            $sql .= " AND (l.loan_account_number LIKE :search OR b.full_name LIKE :search2 OR pt.merchant_transaction_id LIKE :search3)";
            $params[':search'] = "%{$search}%";
            $params[':search2'] = "%{$search}%";
            $params[':search3'] = "%{$search}%";
        }

        if ($status !== '') {
            $sql .= " AND pt.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY pt.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $transactions = $stmt->fetchAll();

        $this->view('collections.index', [
            'title' => 'Collections History - Mahacred',
            'transactions' => $transactions,
            'search' => $search,
            'status' => $status
        ]);
    }

    /**
     * List EMIs due today
     */
    public function today(): void
    {
        $societyId = $this->getSocietyId();
        $today = date('Y-m-d');

        $db = \App\Core\App::db();
        $stmt = $db->prepare("
            SELECT e.*, b.full_name as borrower_name, b.mobile_number, l.loan_account_number,
                   (SELECT status FROM mandates m WHERE m.loan_id = e.loan_id AND m.status = 'ACTIVE' LIMIT 1) as mandate_status
            FROM emi_schedules e
            JOIN borrowers b ON e.borrower_id = b.id
            JOIN loans l ON e.loan_id = l.id
            WHERE e.society_id = ? AND e.due_date = ?
            ORDER BY e.status ASC, b.full_name ASC
        ");
        $stmt->execute([$societyId, $today]);
        $emis = $stmt->fetchAll();

        $this->view('collections.today', [
            'title' => "Today's Due EMIs - Mahacred",
            'emis' => $emis,
            'today' => $today
        ]);
    }

    /**
     * List failed collections
     */
    public function failed(): void
    {
        $societyId = $this->getSocietyId();

        $db = \App\Core\App::db();
        $stmt = $db->prepare("
            SELECT e.*, b.full_name as borrower_name, b.mobile_number, l.loan_account_number,
                   (SELECT status FROM mandates m WHERE m.loan_id = e.loan_id AND m.status = 'ACTIVE' LIMIT 1) as mandate_status
            FROM emi_schedules e
            JOIN borrowers b ON e.borrower_id = b.id
            JOIN loans l ON e.loan_id = l.id
            WHERE e.society_id = ? AND e.status = 'failed'
            ORDER BY e.due_date DESC, b.full_name ASC
        ");
        $stmt->execute([$societyId]);
        $emis = $stmt->fetchAll();

        $this->view('collections.failed', [
            'title' => "Failed Collections - Mahacred",
            'emis' => $emis
        ]);
    }

    /**
     * Retry a failed collection manually
     */
    public function retry(string $id): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();

        // Fetch EMI schedule
        $emi = EmiSchedule::find((int)$id);
        if (!$emi || (int)$emi['society_id'] !== $societyId) {
            $this->redirect('collections/failed', ['error' => 'EMI schedule not found.']);
        }

        if ($emi['status'] !== 'failed' && $emi['status'] !== 'due' && $emi['status'] !== 'overdue') {
            $this->redirect('loans/' . $emi['loan_id'], ['error' => 'This EMI schedule is not in a retryable state.']);
        }

        // Fetch active mandate
        $mandate = Mandate::getActiveMandateForLoan((int)$emi['loan_id']);
        if (!$mandate) {
            $this->redirect('loans/' . $emi['loan_id'], ['error' => 'No active AutoPay mandate found for this loan. Cannot retry.']);
        }

        // Fetch society MID
        $society = Society::findById($societyId);
        $societyMerchantId = $society['phonepe_merchant_id'] ?? null;

        $timestamp = time();
        $attemptCount = $emi['payment_transaction_id'] ? 2 : 1; // Basic counter increment
        $merchantTxnId = "MCTXN_{$societyId}_{$emi['loan_id']}_{$id}_{$timestamp}_{$attemptCount}";

        // 1. Create a payment transaction record in notify_pending state
        $txnId = PaymentTransaction::create([
            'society_id' => $societyId,
            'loan_id' => $emi['loan_id'],
            'borrower_id' => $emi['borrower_id'],
            'emi_schedule_id' => $emi['id'],
            'mandate_id' => $mandate['id'],
            'merchant_transaction_id' => $merchantTxnId,
            'amount' => $emi['total_due'],
            'amount_paise' => (int)round($emi['total_due'] * 100),
            'status' => 'notify_pending',
            'attempt_count' => $attemptCount
        ]);

        try {
            // Log attempt
            $attemptId = PaymentAttempt::create([
                'payment_transaction_id' => $txnId,
                'attempt_number' => $attemptCount,
                'action' => 'notify',
                'created_at' => date('Y-m-d H:i:s')
            ]);

            // Call PhonePe Pre-Notification API
            $result = $this->redemptionService->notify([
                'merchant_subscription_id' => $mandate['merchant_subscription_id'],
                'merchant_transaction_id' => $merchantTxnId,
                'amount' => $emi['total_due']
            ], $societyMerchantId, $societyId);

            if (!$result['success']) {
                // Mark transaction as failed
                PaymentTransaction::update($txnId, [
                    'status' => 'notify_failed',
                    'failure_reason' => $result['message'],
                    'phonepe_response_code' => $result['code'] ?? 'API_FAILURE'
                ]);

                PaymentAttempt::update($attemptId, [
                    'response_payload' => json_encode($result),
                    'is_success' => 0,
                    'error_message' => $result['message']
                ]);

                EmiSchedule::update((int)$id, [
                    'remarks' => 'Retry pre-notification failed: ' . $result['message']
                ]);

                Logger::log('warning', "Manual retry pre-notification failed for EMI ID: {$id}. Reason: {$result['message']}", ['society_id' => $societyId]);
                $this->redirect('loans/' . $emi['loan_id'], ['error' => 'PhonePe pre-notification failed: ' . $result['message']]);
            }

            // Success pre-notification response
            $resData = $result['data'] ?? [];
            PaymentTransaction::update($txnId, [
                'status' => 'notify_sent',
                'notify_sent_at' => date('Y-m-d H:i:s')
            ]);

            PaymentAttempt::update($attemptId, [
                'response_payload' => json_encode($resData),
                'is_success' => 1,
                'phonepe_response_code' => $resData['code'] ?? 'SUCCESS'
            ]);

            EmiSchedule::update((int)$id, [
                'status' => 'notified',
                'payment_transaction_id' => $txnId,
                'notify_sent_at' => date('Y-m-d H:i:s')
            ]);

            Logger::log('info', "Manual retry pre-notification initiated for EMI ID: {$id}. MerchantTxnId: {$merchantTxnId}", ['society_id' => $societyId]);

            $isAutoDebit = (new PhonePeConfig())->isAutoDebitEnabled();
            if ($isAutoDebit) {
                $msg = 'Pre-notification sent successfully. Borrower will be notified, and PhonePe will execute the debit automatically after 24 hours.';
            } else {
                $msg = 'Pre-notification sent successfully. Borrower will be notified, and the debit can be executed after 24 hours.';
            }
            $this->redirect('loans/' . $emi['loan_id'], ['success' => $msg]);

        } catch (\Exception $e) {
            Logger::log('error', "Manual retry pre-notification error: " . $e->getMessage());
            $errorMsg = 'API network error during collection pre-notification retry.';
            if (\App\Core\App::env('APP_DEBUG') === 'true') {
                $errorMsg .= ' Debug Info: ' . $e->getMessage();
            }
            $this->redirect('loans/' . $emi['loan_id'], ['error' => $errorMsg]);
        }
    }

    /**
     * Mark an EMI schedule as paid manually (e.g. Cash / Bank Transfer received)
     */
    public function markPaidManually(string $id): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();

        // Fetch EMI schedule
        $emi = EmiSchedule::find((int)$id);
        if (!$emi || (int)$emi['society_id'] !== $societyId) {
            $this->redirect('loans', ['error' => 'EMI schedule not found.']);
        }

        if ($emi['status'] === 'paid') {
            $this->redirect('loans/' . $emi['loan_id'], ['info' => 'This EMI schedule is already marked as paid.']);
        }

        $reason = trim($this->input('reason', ''));
        if (empty($reason)) {
            $this->redirect('loans/' . $emi['loan_id'], ['error' => 'Please provide a valid payment reference or reason to mark manually.']);
        }

        $adminId = Session::get('admin_id');
        $oldEmiStatus = $emi['status'];

        // 1. Update EMI Schedule
        EmiSchedule::update((int)$id, [
            'status' => 'paid',
            'paid_amount' => $emi['total_due'],
            'paid_at' => date('Y-m-d H:i:s'),
            'remarks' => "Marked Paid Manually by Admin. Ref: {$reason}"
        ]);

        // 2. Update Loan Account
        $loan = Loan::find((int)$emi['loan_id']);
        $newOutstanding = max(0, (float)$loan['outstanding_amount'] - (float)$emi['emi_amount']);
        $newPaidInst = (int)$loan['paid_installments'] + 1;
        $newPendingInst = max(0, (int)$loan['total_installments'] - $newPaidInst);

        $loanUpdate = [
            'outstanding_amount' => $newOutstanding,
            'paid_installments' => $newPaidInst,
            'pending_installments' => $newPendingInst
        ];

        // Auto close loan if fully paid
        if ($newPendingInst === 0) {
            $loanUpdate['status'] = 'closed';
        }

        Loan::update((int)$emi['loan_id'], $loanUpdate);

        // 3. Create Audit Log
        \App\Models\AuditLog::create([
            'admin_id' => $adminId,
            'society_id' => $societyId,
            'action' => 'emi.manual_paid',
            'entity_type' => 'emi_schedule',
            'entity_id' => $emi['id'],
            'old_values' => json_encode(['status' => $oldEmiStatus]),
            'new_values' => json_encode(['status' => 'paid', 'paid_amount' => $emi['total_due'], 'reason' => $reason]),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);

        Logger::log('info', "EMI ID {$id} marked paid manually by Admin ID {$adminId}. Reason: {$reason}", ['society_id' => $societyId]);

        $this->redirect('loans/' . $emi['loan_id'], ['success' => 'EMI marked as paid manually. Loan account outstanding updated.']);
    }

    /**
     * Refund a successful transaction on PhonePe
     */
    public function refund(string $id): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();

        // 1. Fetch payment transaction
        $txn = PaymentTransaction::find((int)$id);
        if (!$txn || (int)$txn['society_id'] !== $societyId) {
            $this->redirect('collections', ['error' => 'Payment transaction not found.']);
        }

        if ($txn['status'] !== 'success') {
            $this->redirect('loans/' . $txn['loan_id'], ['error' => 'Only successful transactions can be refunded.']);
        }

        // Fetch society configuration to get PhonePe merchant ID
        $society = Society::findById($societyId);
        $societyMerchantId = $society['phonepe_merchant_id'] ?? null;

        $config = new PhonePeConfig();
        $tokenManager = new PhonePeTokenManager($config);
        $client = new PhonePeClient($config, $tokenManager);
        $refundService = new RefundService($client, $config);

        $timestamp = time();
        $merchantRefundId = "REF_" . $txn['merchant_transaction_id'] . "_" . $timestamp;

        try {
            // Create attempt log
            $attemptId = PaymentAttempt::create([
                'payment_transaction_id' => $txn['id'],
                'attempt_number' => (int)$txn['attempt_count'] + 1,
                'action' => 'status_check',
                'created_at' => date('Y-m-d H:i:s')
            ]);

            // Call PhonePe Refund API
            $result = $refundService->initiate([
                'merchant_refund_id' => $merchantRefundId,
                'original_merchant_order_id' => $txn['merchant_transaction_id'],
                'amount' => $txn['amount']
            ], $societyMerchantId, $societyId);

            if (!$result['success']) {
                PaymentAttempt::update($attemptId, [
                    'response_payload' => json_encode($result),
                    'is_success' => 0,
                    'error_message' => $result['message']
                ]);

                Logger::log('error', "PhonePe Refund initiation failed for Txn ID: {$id}. Reason: {$result['message']}", ['society_id' => $societyId]);
                $this->redirect('loans/' . $txn['loan_id'], ['error' => 'PhonePe Refund failed: ' . $result['message']]);
            }

            // Sync/Verify status (Refund is typically processed asynchronously)
            $statusCheck = $refundService->getStatus($merchantRefundId, $societyMerchantId, $societyId);
            $refundState = $statusCheck['success'] ? $statusCheck['status'] : 'PENDING';

            // Log successful attempt
            PaymentAttempt::update($attemptId, [
                'response_payload' => json_encode($statusCheck['raw_data'] ?? $result),
                'is_success' => 1,
                'phonepe_response_code' => $statusCheck['response_code'] ?? 'SUCCESS'
            ]);

            // Update transaction status locally
            PaymentTransaction::update((int)$txn['id'], [
                'status' => 'refunded',
                'completed_at' => date('Y-m-d H:i:s'),
                'failure_reason' => $statusCheck['failure_reason'] ?? 'Refund processed'
            ]);

            // Update EMI schedule status back to 'failed' (so it can be recollected if needed)
            $emi = EmiSchedule::find((int)$txn['emi_schedule_id']);
            EmiSchedule::update((int)$txn['emi_schedule_id'], [
                'status' => 'failed',
                'paid_amount' => 0.00,
                'paid_at' => null,
                'remarks' => "Refunded via PhonePe. Refund ID: {$merchantRefundId}. State: {$refundState}"
            ]);

            // Revert Loan Ledger (increase outstanding amount, decrement paid installments)
            $loan = Loan::find((int)$txn['loan_id']);
            $newOutstanding = (float)$loan['outstanding_amount'] + (float)$emi['emi_amount'];
            $newPaidInst = max(0, (int)$loan['paid_installments'] - 1);
            $newPendingInst = max(0, (int)$loan['total_installments'] - $newPaidInst);

            Loan::update((int)$txn['loan_id'], [
                'outstanding_amount' => $newOutstanding,
                'paid_installments' => $newPaidInst,
                'pending_installments' => $newPendingInst,
                'status' => 'active'
            ]);

            // Create Audit Log
            \App\Models\AuditLog::create([
                'admin_id' => Session::get('admin_id'),
                'society_id' => $societyId,
                'action' => 'emi.refunded',
                'entity_type' => 'payment_transaction',
                'entity_id' => $txn['id'],
                'old_values' => json_encode(['status' => 'success']),
                'new_values' => json_encode(['status' => 'refunded', 'refund_id' => $merchantRefundId, 'state' => $refundState]),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);

            Logger::log('info', "Refund successful: Transaction {$txn['merchant_transaction_id']} refunded. Loan {$loan['loan_account_number']} balance restored.", ['society_id' => $societyId]);

            $this->redirect('loans/' . $txn['loan_id'], ['success' => 'Refund processed successfully. Loan ledger and EMI schedule reverted.']);

        } catch (\Exception $e) {
            Logger::log('error', "Exception during refund: " . $e->getMessage());
            $errorMsg = 'Failed to execute refund due to API connection error.';
            if (\App\Core\App::env('APP_DEBUG') === 'true') {
                $errorMsg .= ' Debug Info: ' . $e->getMessage();
            }
            $this->redirect('loans/' . $txn['loan_id'], ['error' => $errorMsg]);
        }
    }
}
