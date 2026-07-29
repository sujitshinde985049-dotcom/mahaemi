<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Core\Session;
use App\Core\Logger;
use App\Models\Mandate;
use App\Models\MandateEvent;
use App\Models\Loan;
use App\Models\Borrower;
use App\Models\Society;
use App\Services\PhonePe\PhonePeConfig;
use App\Services\PhonePe\PhonePeTokenManager;
use App\Services\PhonePe\PhonePeClient;
use App\Services\PhonePe\SubscriptionService;
use App\Services\PhonePe\ResponseMapper;

class MandateController extends Controller
{
    private SubscriptionService $subscriptionService;
    private PhonePeConfig $phonePeConfig;

    public function __construct()
    {
        $this->requireAuth();
        
        $this->phonePeConfig = new PhonePeConfig();
        $tokenManager = new PhonePeTokenManager($this->phonePeConfig);
        $client = new PhonePeClient($this->phonePeConfig, $tokenManager);
        $this->subscriptionService = new SubscriptionService($client, $this->phonePeConfig);
    }

    /**
     * List mandates
     */
    public function index(): void
    {
        $search = trim($this->query('search', ''));
        $status = trim($this->query('status', ''));
        $societyId = $this->getSocietyId();

        $db = \App\Core\App::db();
        
        $sql = "SELECT m.*, b.full_name as borrower_name, l.loan_account_number 
                FROM mandates m
                JOIN borrowers b ON m.borrower_id = b.id
                JOIN loans l ON m.loan_id = l.id
                WHERE m.society_id = :society_id";
        
        $params = [':society_id' => $societyId];

        if ($search !== '') {
            $sql .= " AND (l.loan_account_number LIKE :search OR b.full_name LIKE :search2 OR m.merchant_subscription_id LIKE :search3)";
            $params[':search'] = "%{$search}%";
            $params[':search2'] = "%{$search}%";
            $params[':search3'] = "%{$search}%";
        }

        if ($status !== '') {
            $sql .= " AND m.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY m.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $mandates = $stmt->fetchAll();

        $this->view('mandates.index', [
            'title' => 'Mandates - Mahacred',
            'mandates' => $mandates,
            'search' => $search,
            'status' => $status
        ]);
    }

    /**
     * Show create mandate form
     */
    public function create(): void
    {
        $loanId = (int)$this->query('loan_id');
        $societyId = $this->getSocietyId();

        $loan = Loan::find($loanId);
        if (!$loan || (int)$loan['society_id'] !== $societyId) {
            $this->redirect('loans', ['error' => 'Invalid loan account specified.']);
        }

        // Check if there is already an active mandate for this loan
        $activeMandate = Mandate::getActiveMandateForLoan($loanId);
        if ($activeMandate) {
            $this->redirect('loans/' . $loanId, ['error' => 'An active AutoPay mandate already exists for this loan account.']);
        }

        // Check for any pending mandates
        $pendingMandate = Mandate::queryOne(
            "SELECT id FROM mandates WHERE loan_id = :lid AND status IN ('CREATED', 'PENDING') LIMIT 1",
            [':lid' => $loanId]
        );
        if ($pendingMandate) {
            $this->redirect('loans/' . $loanId, ['info' => 'A mandate registration is already in progress. Please approve or refresh its status.']);
        }

        $borrower = Borrower::find((int)$loan['borrower_id']);

        $this->view('mandates.create', [
            'title' => 'Create Mandate - ' . $loan['loan_account_number'],
            'loan' => $loan,
            'borrower' => $borrower
        ]);
    }

    /**
     * Generate mandate on PhonePe UAT/Prod and save to database
     */
    public function store(): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();

        $loanId = (int)$this->input('loan_id');
        $loan = Loan::find($loanId);

        if (!$loan || (int)$loan['society_id'] !== $societyId) {
            $this->redirect('loans', ['error' => 'Invalid loan account.']);
        }

        $borrower = Borrower::find((int)$loan['borrower_id']);

        $validFrom = $this->input('valid_from', date('Y-m-d'));
        $validUpto = $this->input('valid_upto', $loan['end_date']);
        $maxAmount = (float)$this->input('max_amount', $loan['emi_amount']);
        $recurringCount = (int)$this->input('recurring_count', $loan['total_installments']);

        $v = new Validator([
            'valid_from' => $validFrom,
            'valid_upto' => $validUpto,
            'max_amount' => $maxAmount,
            'recurring_count' => $recurringCount
        ]);

        $v->required('valid_from', 'Start Date is required')
          ->date('valid_from', 'Invalid Start Date')
          ->required('valid_upto', 'Expiry Date is required')
          ->date('valid_upto', 'Invalid Expiry Date')
          ->required('max_amount', 'Max amount is required')
          ->numeric('max_amount', 'Max amount must be numeric')
          ->required('recurring_count', 'Recurring count is required');

        if ($maxAmount < (float)$loan['emi_amount']) {
            $v->addError('max_amount', 'Max Debit amount cannot be less than the EMI amount.');
        }

        if (!$v->isValid()) {
            Session::set('_flash_error', 'Please resolve validation errors.');
            $this->view('mandates.create', [
                'title' => 'Create Mandate - ' . $loan['loan_account_number'],
                'loan' => $loan,
                'borrower' => $borrower,
                'errors' => $v->getErrors()
            ]);
            return;
        }

        // Generate unique merchant subscription ID & merchant user ID
        $timestamp = time();
        $merchantSubId = "MCSUB_{$societyId}_{$loanId}_{$timestamp}";
        $merchantUserId = "MCUSR_{$societyId}_{$borrower['id']}";

        // Fetch society configuration to get PhonePe merchant ID
        $society = Society::findById($societyId);
        $societyMerchantId = $society['phonepe_merchant_id'] ?? null;

        // Call PhonePe Subscription Create
        $apiParams = [
            'merchant_subscription_id' => $merchantSubId,
            'merchant_user_id' => $merchantUserId,
            'max_amount' => $maxAmount,
            'frequency' => $loan['frequency'],
            'recurring_count' => $recurringCount,
            'borrower_mobile' => $borrower['mobile_number'],
            'valid_upto' => $validUpto,
            'subscription_type' => 'FIXED'
        ];

        try {
            $result = $this->subscriptionService->create($apiParams, $societyMerchantId, $societyId);

            if (!$result['success']) {
                Logger::log('error', "PhonePe mandate creation failed: {$result['message']}", ['loan_id' => $loanId]);
                Session::set('_flash_error', 'Failed to initialize mandate with PhonePe: ' . $result['message']);
                $this->view('mandates.create', [
                    'title' => 'Create Mandate - ' . $loan['loan_account_number'],
                    'loan' => $loan,
                    'borrower' => $borrower,
                ]);
                return;
            }

            // Create record
            $mandateId = Mandate::create([
                'society_id' => $societyId,
                'loan_id' => $loanId,
                'borrower_id' => $borrower['id'],
                'merchant_subscription_id' => $merchantSubId,
                'phonepe_subscription_id' => $result['subscriptionId'],
                'merchant_user_id' => $merchantUserId,
                'merchant_id' => $this->phonePeConfig->getMerchantId($societyMerchantId),
                'auth_amount' => 0.00,
                'max_amount' => $maxAmount,
                'frequency' => strtoupper($loan['frequency']),
                'subscription_type' => 'FIXED',
                'recurring_count' => $recurringCount,
                'valid_from' => $validFrom,
                'valid_upto' => $validUpto,
                'status' => ResponseMapper::mapSubscriptionStatus($result['status']),
                'checkout_url' => $result['checkout_url'],
                'created_by' => Session::get('admin_id')
            ]);

            // Add Event Log
            MandateEvent::create([
                'mandate_id' => $mandateId,
                'event_type' => 'SUBSCRIPTION_CREATED',
                'old_status' => null,
                'new_status' => ResponseMapper::mapSubscriptionStatus($result['status']),
                'event_data' => json_encode($result['data']),
                'source' => 'api_call'
            ]);

            Logger::log('info', "Mandate created locally and registered on PhonePe. ID: {$mandateId}. MerchantSubId: {$merchantSubId}", ['society_id' => $societyId]);

            $this->redirect('mandates/' . $mandateId, ['success' => 'Mandate registration link generated. Please present it to the borrower.']);

        } catch (\Exception $e) {
            Logger::log('error', "Exception during PhonePe mandate creation: " . $e->getMessage());
            $errorMsg = 'API network error. Please try again.';
            if (\App\Core\App::env('APP_DEBUG') === 'true') {
                $errorMsg .= ' Debug Info: ' . $e->getMessage();
            }
            $this->redirect('loans/' . $loanId, ['error' => $errorMsg]);
        }
    }

    /**
     * Show mandate details, QR code, checkout link, status change log
     */
    public function show(string $id): void
    {
        $societyId = $this->getSocietyId();
        $mandate = Mandate::find((int)$id);

        if (!$mandate || (int)$mandate['society_id'] !== $societyId) {
            $this->redirect('mandates', ['error' => 'Mandate not found.']);
        }

        $loan = Loan::find((int)$mandate['loan_id']);
        $borrower = Borrower::find((int)$mandate['borrower_id']);

        // Fetch events
        $events = MandateEvent::query(
            "SELECT * FROM mandate_events WHERE mandate_id = :mid ORDER BY id DESC",
            [':mid' => $id]
        );

        $this->view('mandates.show', [
            'title' => 'Mandate Details - ' . $mandate['merchant_subscription_id'],
            'mandate' => $mandate,
            'loan' => $loan,
            'borrower' => $borrower,
            'events' => $events
        ]);
    }

    /**
     * Force refresh mandate status from PhonePe API
     */
    public function refreshStatus(string $id): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();
        $mandate = Mandate::find((int)$id);

        if (!$mandate || (int)$mandate['society_id'] !== $societyId) {
            $this->redirect('mandates', ['error' => 'Mandate not found.']);
        }

        $society = Society::findById($societyId);
        $societyMerchantId = $society['phonepe_merchant_id'] ?? null;

        try {
            $result = $this->subscriptionService->getStatus($mandate['merchant_subscription_id'], $societyMerchantId, $societyId);

            if (!$result['success']) {
                $this->redirect('mandates/' . $id, ['error' => 'Failed to refresh status from PhonePe: ' . $result['message']]);
            }

            $newStatus = ResponseMapper::mapSubscriptionStatus($result['status']);
            $oldStatus = $mandate['status'];

            $updateData = [
                'status' => $newStatus,
                'status_last_checked' => date('Y-m-d H:i:s'),
                'failure_reason' => $result['failure_reason']
            ];

            if ($result['phonepe_subscription_id']) {
                $updateData['phonepe_subscription_id'] = $result['phonepe_subscription_id'];
            }

            Mandate::update((int)$id, $updateData);

            if ($oldStatus !== $newStatus) {
                MandateEvent::create([
                    'mandate_id' => $id,
                    'event_type' => 'STATUS_CHANGED',
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'event_data' => json_encode($result['raw_data']),
                    'source' => 'status_poll'
                ]);
                Logger::log('info', "Mandate status updated via manual poll from {$oldStatus} to {$newStatus} (ID: {$id})", ['society_id' => $societyId]);
            }

            $this->redirect('mandates/' . $id, ['success' => 'Mandate status refreshed successfully. Current state: ' . $newStatus]);

        } catch (\Exception $e) {
            Logger::log('error', "Exception during status refresh: " . $e->getMessage());
            $errorMsg = 'Failed to query status due to network error.';
            if (\App\Core\App::env('APP_DEBUG') === 'true') {
                $errorMsg .= ' Debug Info: ' . $e->getMessage();
            }
            $this->redirect('mandates/' . $id, ['error' => $errorMsg]);
        }
    }

    /**
     * Cancel an active mandate on PhonePe
     */
    public function cancel(string $id): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();
        $mandate = Mandate::find((int)$id);

        if (!$mandate || (int)$mandate['society_id'] !== $societyId) {
            $this->redirect('mandates', ['error' => 'Mandate not found.']);
        }

        if ($mandate['status'] !== 'ACTIVE') {
            $this->redirect('mandates/' . $id, ['error' => 'Only active mandates can be cancelled.']);
        }

        $society = Society::findById($societyId);
        $societyMerchantId = $society['phonepe_merchant_id'] ?? null;

        try {
            $result = $this->subscriptionService->cancel($mandate['merchant_subscription_id'], $societyMerchantId, $societyId);

            if (!$result['success']) {
                $this->redirect('mandates/' . $id, ['error' => 'Failed to cancel mandate on PhonePe: ' . $result['message']]);
            }

            $newStatus = ResponseMapper::mapSubscriptionStatus($result['status']);
            $oldStatus = $mandate['status'];

            Mandate::update((int)$id, [
                'status' => $newStatus,
                'status_last_checked' => date('Y-m-d H:i:s')
            ]);

            MandateEvent::create([
                'mandate_id' => $id,
                'event_type' => 'SUBSCRIPTION_CANCELLED',
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'event_data' => json_encode($result['raw_data']),
                'source' => 'manual'
            ]);

            Logger::log('info', "Mandate cancelled manually by user. ID: {$id}. MerchantSubId: {$mandate['merchant_subscription_id']}", ['society_id' => $societyId]);

            $this->redirect('mandates/' . $id, ['success' => 'Mandate cancellation requested. Current state: ' . $newStatus]);

        } catch (\Exception $e) {
            Logger::log('error', "Exception during mandate cancellation: " . $e->getMessage());
            $errorMsg = 'Failed to cancel mandate due to API connection error.';
            if (\App\Core\App::env('APP_DEBUG') === 'true') {
                $errorMsg .= ' Debug Info: ' . $e->getMessage();
            }
            $this->redirect('mandates/' . $id, ['error' => $errorMsg]);
        }
    }
}
