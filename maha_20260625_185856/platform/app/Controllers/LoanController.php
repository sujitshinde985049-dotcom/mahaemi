<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Core\Session;
use App\Core\Logger;
use App\Models\Loan;
use App\Models\Borrower;
use App\Models\EmiSchedule;
use App\Models\Mandate;

class LoanController extends Controller
{
    public function __construct()
    {
        $this->requireAuth();
    }

    /**
     * List loans
     */
    public function index(): void
    {
        $search = trim($this->query('search', ''));
        $status = trim($this->query('status', ''));
        $societyId = $this->getSocietyId();

        $db = \App\Core\App::db();
        
        $sql = "SELECT l.*, b.full_name as borrower_name, b.mobile_number as borrower_mobile,
                   (SELECT status FROM mandates m WHERE m.loan_id = l.id AND m.status = 'ACTIVE' LIMIT 1) as mandate_status
                FROM loans l 
                JOIN borrowers b ON l.borrower_id = b.id
                WHERE l.society_id = :society_id";
        
        $params = [':society_id' => $societyId];

        if ($search !== '') {
            $sql .= " AND (l.loan_account_number LIKE :search OR b.full_name LIKE :search2)";
            $params[':search'] = "%{$search}%";
            $params[':search2'] = "%{$search}%";
        }

        if ($status !== '') {
            $sql .= " AND l.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY l.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $loans = $stmt->fetchAll();

        $this->view('loans.index', [
            'title' => 'Loans - Mahacred',
            'loans' => $loans,
            'search' => $search,
            'status' => $status
        ]);
    }

    /**
     * Show create loan form
     */
    public function create(): void
    {
        $borrowerId = $this->query('borrower_id');
        $societyId = $this->getSocietyId();

        $borrowers = Borrower::query(
            "SELECT id, full_name, mobile_number, customer_reference_no FROM borrowers WHERE society_id = :sid AND status = 'active' ORDER BY full_name ASC",
            [':sid' => $societyId]
        );

        $this->view('loans.create', [
            'title' => 'Create Loan - Mahacred',
            'borrowers' => $borrowers,
            'selected_borrower_id' => $borrowerId
        ]);
    }

    /**
     * Store new loan and generate schedule
     */
    public function store(): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();

        $data = [
            'society_id' => $societyId,
            'borrower_id' => (int)$this->input('borrower_id'),
            'loan_account_number' => trim($this->input('loan_account_number', '')),
            'loan_type' => $this->input('loan_type', 'term_loan'),
            'principal_amount' => (float)$this->input('principal_amount'),
            'outstanding_amount' => (float)$this->input('principal_amount'), // Initial matches principal
            'emi_amount' => (float)$this->input('emi_amount'),
            'penalty_amount' => 0.00,
            'interest_rate' => trim($this->input('interest_rate')) !== '' ? (float)$this->input('interest_rate') : null,
            'start_date' => $this->input('start_date'),
            'frequency' => $this->input('frequency', 'monthly'),
            'due_day' => trim($this->input('due_day')) !== '' ? (int)$this->input('due_day') : null,
            'total_installments' => (int)$this->input('total_installments'),
            'paid_installments' => 0,
            'pending_installments' => (int)$this->input('total_installments'),
            'overdue_installments' => 0,
            'status' => 'active',
            'remarks' => trim($this->input('remarks', '')) ?: null,
            'created_by' => Session::get('admin_id')
        ];

        $v = new Validator($data);
        $v->required('borrower_id', 'Borrower is required')
          ->required('loan_account_number', 'Loan Account Number is required')
          ->required('principal_amount', 'Principal Amount is required')
          ->numeric('principal_amount', 'Principal must be numeric')
          ->required('emi_amount', 'EMI Amount is required')
          ->numeric('emi_amount', 'EMI must be numeric')
          ->required('start_date', 'Start Date is required')
          ->date('start_date', 'Invalid Start Date')
          ->required('total_installments', 'Total Installments is required')
          ->integer('total_installments', 'Installments must be an integer');

        if ($data['frequency'] === 'monthly' && $data['due_day'] === null) {
            $v->addError('due_day', 'Due day is required for monthly frequency.');
        }

        if ($data['due_day'] !== null && ($data['due_day'] < 1 || $data['due_day'] > 28)) {
            $v->addError('due_day', 'Due day must be between 1 and 28 to avoid month-end issues.');
        }

        // Check if borrower exists and belongs to this society
        $borrower = Borrower::find($data['borrower_id']);
        if (!$borrower || (int)$borrower['society_id'] !== $societyId) {
            $v->addError('borrower_id', 'Selected borrower is invalid.');
        }

        // Check unique account number in society
        $dupAccount = Loan::queryOne(
            "SELECT id FROM loans WHERE society_id = :sid AND loan_account_number = :account LIMIT 1",
            [':sid' => $societyId, ':account' => $data['loan_account_number']]
        );
        if ($dupAccount) {
            $v->addError('loan_account_number', 'This Loan Account Number is already registered.');
        }

        if (!$v->isValid()) {
            $borrowers = Borrower::query(
                "SELECT id, full_name, mobile_number FROM borrowers WHERE society_id = :sid AND status = 'active' ORDER BY full_name ASC",
                [':sid' => $societyId]
            );
            Session::set('_flash_error', 'Please resolve validation errors.');
            $this->view('loans.create', [
                'title' => 'Create Loan - Mahacred',
                'borrowers' => $borrowers,
                'errors' => $v->getErrors(),
                'data' => $data,
                'selected_borrower_id' => $data['borrower_id']
            ]);
            return;
        }

        // Calculate end date based on installments and frequency
        $startDateObj = new \DateTime($data['start_date']);
        $endDateObj = clone $startDateObj;
        if ($data['frequency'] === 'monthly') {
            $endDateObj->modify('+' . $data['total_installments'] . ' months');
        } elseif ($data['frequency'] === 'weekly') {
            $endDateObj->modify('+' . ($data['total_installments'] * 7) . ' days');
        } elseif ($data['frequency'] === 'daily') {
            $endDateObj->modify('+' . $data['total_installments'] . ' days');
        }
        $data['end_date'] = $endDateObj->format('Y-m-d');

        // Create Loan
        $loanId = Loan::create($data);
        $data['id'] = $loanId;

        // Generate Schedules
        $schedulesCount = EmiSchedule::generateSchedule($data);

        Logger::log('info', "Loan created: Account {$data['loan_account_number']} (ID: {$loanId}) with {$schedulesCount} EMI schedule entries generated.", ['society_id' => $societyId]);

        $this->redirect('loans/' . $loanId, ['success' => "Loan account created and {$schedulesCount} EMI schedule entries generated."]);
    }

    /**
     * Show loan details and schedules
     */
    public function show(string $id): void
    {
        $societyId = $this->getSocietyId();
        $loan = Loan::find((int)$id);

        if (!$loan || (int)$loan['society_id'] !== $societyId) {
            $this->redirect('loans', ['error' => 'Loan account not found.']);
        }

        $borrower = Borrower::find((int)$loan['borrower_id']);
        $schedules = EmiSchedule::getByLoan((int)$id);
        
        // Find active mandate
        $mandate = Mandate::getActiveMandateForLoan((int)$id);

        // Fetch recent payments for this loan
        $db = \App\Core\App::db();
        $stmt = $db->prepare("
            SELECT pt.*, m.merchant_subscription_id 
            FROM payment_transactions pt
            JOIN mandates m ON pt.mandate_id = m.id
            WHERE pt.loan_id = ?
            ORDER BY pt.id DESC LIMIT 10
        ");
        $stmt->execute([$id]);
        $transactions = $stmt->fetchAll();

        $this->view('loans.show', [
            'title' => 'Loan Details - ' . $loan['loan_account_number'],
            'loan' => $loan,
            'borrower' => $borrower,
            'schedules' => $schedules,
            'mandate' => $mandate,
            'transactions' => $transactions
        ]);
    }

    /**
     * Edit loan info (remarks and status only)
     */
    public function edit(string $id): void
    {
        $societyId = $this->getSocietyId();
        $loan = Loan::find((int)$id);

        if (!$loan || (int)$loan['society_id'] !== $societyId) {
            $this->redirect('loans', ['error' => 'Loan account not found.']);
        }

        $borrower = Borrower::find((int)$loan['borrower_id']);

        $this->view('loans.edit', [
            'title' => 'Edit Loan - ' . $loan['loan_account_number'],
            'loan' => $loan,
            'borrower' => $borrower
        ]);
    }

    /**
     * Update loan record
     */
    public function update(string $id): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();
        $loan = Loan::find((int)$id);

        if (!$loan || (int)$loan['society_id'] !== $societyId) {
            $this->redirect('loans', ['error' => 'Loan account not found.']);
        }

        $status = $this->input('status', 'active');
        $remarks = trim($this->input('remarks', ''));

        $v = new Validator(['status' => $status]);
        $v->required('status', 'Status is required');

        if (!$v->isValid()) {
            $borrower = Borrower::find((int)$loan['borrower_id']);
            Session::set('_flash_error', 'Invalid status configuration.');
            $this->view('loans.edit', [
                'title' => 'Edit Loan - ' . $loan['loan_account_number'],
                'errors' => $v->getErrors(),
                'loan' => array_merge($loan, ['status' => $status, 'remarks' => $remarks]),
                'borrower' => $borrower
            ]);
            return;
        }

        Loan::update((int)$id, [
            'status' => $status,
            'remarks' => $remarks ?: null
        ]);

        Logger::log('info', "Loan account status updated: Account {$loan['loan_account_number']} is now {$status}.", ['society_id' => $societyId]);

        $this->redirect('loans/' . $id, ['success' => 'Loan details updated successfully.']);
    }

    /**
     * Dedicated EMI schedule view
     */
    public function emiSchedule(string $id): void
    {
        $societyId = $this->getSocietyId();
        $loan = Loan::find((int)$id);

        if (!$loan || (int)$loan['society_id'] !== $societyId) {
            $this->redirect('loans', ['error' => 'Loan account not found.']);
        }

        $borrower = Borrower::find((int)$loan['borrower_id']);
        $schedules = EmiSchedule::getByLoan((int)$id);

        $this->view('loans.emi-schedule', [
            'title' => 'EMI Schedule - ' . $loan['loan_account_number'],
            'loan' => $loan,
            'borrower' => $borrower,
            'schedules' => $schedules
        ]);
    }
}
