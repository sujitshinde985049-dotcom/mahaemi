<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Core\Session;
use App\Core\Logger;
use App\Models\Borrower;
use App\Models\Loan;

class BorrowerController extends Controller
{
    public function __construct()
    {
        $this->requireAuth();
    }

    /**
     * List borrowers
     */
    public function index(): void
    {
        $search = trim($this->query('search', ''));
        $societyId = $this->getSocietyId();

        $db = \App\Core\App::db();
        
        $sql = "SELECT b.*, 
                   (SELECT COUNT(*) FROM loans l WHERE l.borrower_id = b.id) as active_loans_count
                FROM borrowers b 
                WHERE b.society_id = :society_id";
        
        $params = [':society_id' => $societyId];

        if ($search !== '') {
            $sql .= " AND (b.full_name LIKE :search OR b.mobile_number LIKE :search2 OR b.customer_reference_no LIKE :search3)";
            $params[':search'] = "%{$search}%";
            $params[':search2'] = "%{$search}%";
            $params[':search3'] = "%{$search}%";
        }

        $sql .= " ORDER BY b.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $borrowers = $stmt->fetchAll();

        $this->view('borrowers.index', [
            'title' => 'Borrowers - Mahacred',
            'borrowers' => $borrowers,
            'search' => $search
        ]);
    }

    /**
     * Show create form
     */
    public function create(): void
    {
        $this->view('borrowers.create', [
            'title' => 'Add Borrower - Mahacred'
        ]);
    }

    /**
     * Store borrower record
     */
    public function store(): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();

        $data = [
            'society_id' => $societyId,
            'full_name' => trim($this->input('full_name', '')),
            'mobile_number' => trim($this->input('mobile_number', '')),
            'alternate_mobile' => trim($this->input('alternate_mobile', '')) ?: null,
            'email' => trim($this->input('email', '')) ?: null,
            'address' => trim($this->input('address', '')) ?: null,
            'city' => trim($this->input('city', '')) ?: null,
            'district' => trim($this->input('district', '')) ?: null,
            'state' => trim($this->input('state', '')) ?: null,
            'pincode' => trim($this->input('pincode', '')) ?: null,
            'id_proof_type' => $this->input('id_proof_type') ?: null,
            'id_proof_last4' => trim($this->input('id_proof_last4', '')) ?: null,
            'customer_reference_no' => trim($this->input('customer_reference_no', '')) ?: null,
            'notes' => trim($this->input('notes', '')) ?: null,
            'status' => 'active',
            'created_by' => Session::get('admin_id')
        ];

        $v = new Validator($data);
        $v->required('full_name', 'Full Name is required')
          ->min('full_name', 3, 'Full name must be at least 3 characters')
          ->required('mobile_number', 'Mobile Number is required')
          ->mobile('mobile_number', 'Mobile number must be a valid 10-digit number');

        if ($data['alternate_mobile']) {
            $v->mobile('alternate_mobile', 'Alternate mobile must be a valid 10-digit number');
        }
        if ($data['email']) {
            $v->email('email', 'Invalid email address');
        }
        if ($data['pincode']) {
            $v->regex('pincode', '/^\d{6}$/', 'Pincode must be a valid 6-digit number');
        }
        if ($data['id_proof_last4']) {
            $v->regex('id_proof_last4', '/^\d{4}$/', 'ID proof must show the last 4 digits');
        }

        // Check duplicate mobile in same society
        if ($data['mobile_number']) {
            $dupMobile = Borrower::queryOne(
                "SELECT id FROM borrowers WHERE society_id = :sid AND mobile_number = :mobile LIMIT 1",
                [':sid' => $societyId, ':mobile' => $data['mobile_number']]
            );
            if ($dupMobile) {
                $v->addError('mobile_number', 'A borrower with this mobile number is already registered.');
            }
        }

        // Check duplicate reference no in same society
        if ($data['customer_reference_no']) {
            $dupRef = Borrower::queryOne(
                "SELECT id FROM borrowers WHERE society_id = :sid AND customer_reference_no = :ref LIMIT 1",
                [':sid' => $societyId, ':ref' => $data['customer_reference_no']]
            );
            if ($dupRef) {
                $v->addError('customer_reference_no', 'This customer reference number is already in use.');
            }
        }

        if (!$v->isValid()) {
            Session::set('_flash_error', 'Please resolve validation errors.');
            $this->view('borrowers.create', [
                'title' => 'Add Borrower - Mahacred',
                'errors' => $v->getErrors(),
                'data' => $data
            ]);
            return;
        }

        $id = Borrower::create($data);
        Logger::log('info', "Borrower created: {$data['full_name']} (ID: {$id})", ['society_id' => $societyId]);

        $this->redirect('borrowers/' . $id, ['success' => 'Borrower added successfully.']);
    }

    /**
     * Show borrower details and loans
     */
    public function show(string $id): void
    {
        $societyId = $this->getSocietyId();
        $borrower = Borrower::find((int)$id);

        if (!$borrower || (int)$borrower['society_id'] !== $societyId) {
            $this->redirect('borrowers', ['error' => 'Borrower not found.']);
        }

        // Fetch loans
        $loans = Loan::query(
            "SELECT * FROM loans WHERE borrower_id = :bid AND society_id = :sid ORDER BY id DESC",
            [':bid' => $id, ':sid' => $societyId]
        );

        $this->view('borrowers.show', [
            'title' => 'Borrower Details - ' . $borrower['full_name'],
            'borrower' => $borrower,
            'loans' => $loans
        ]);
    }

    /**
     * Show edit form
     */
    public function edit(string $id): void
    {
        $societyId = $this->getSocietyId();
        $borrower = Borrower::find((int)$id);

        if (!$borrower || (int)$borrower['society_id'] !== $societyId) {
            $this->redirect('borrowers', ['error' => 'Borrower not found.']);
        }

        $this->view('borrowers.edit', [
            'title' => 'Edit Borrower - ' . $borrower['full_name'],
            'borrower' => $borrower
        ]);
    }

    /**
     * Update borrower record
     */
    public function update(string $id): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();
        $borrower = Borrower::find((int)$id);

        if (!$borrower || (int)$borrower['society_id'] !== $societyId) {
            $this->redirect('borrowers', ['error' => 'Borrower not found.']);
        }

        $data = [
            'full_name' => trim($this->input('full_name', '')),
            'mobile_number' => trim($this->input('mobile_number', '')),
            'alternate_mobile' => trim($this->input('alternate_mobile', '')) ?: null,
            'email' => trim($this->input('email', '')) ?: null,
            'address' => trim($this->input('address', '')) ?: null,
            'city' => trim($this->input('city', '')) ?: null,
            'district' => trim($this->input('district', '')) ?: null,
            'state' => trim($this->input('state', '')) ?: null,
            'pincode' => trim($this->input('pincode', '')) ?: null,
            'id_proof_type' => $this->input('id_proof_type') ?: null,
            'id_proof_last4' => trim($this->input('id_proof_last4', '')) ?: null,
            'customer_reference_no' => trim($this->input('customer_reference_no', '')) ?: null,
            'notes' => trim($this->input('notes', '')) ?: null,
            'status' => $this->input('status', 'active')
        ];

        $v = new Validator($data);
        $v->required('full_name', 'Full Name is required')
          ->min('full_name', 3, 'Full name must be at least 3 characters')
          ->required('mobile_number', 'Mobile Number is required')
          ->mobile('mobile_number', 'Mobile number must be a valid 10-digit number');

        if ($data['alternate_mobile']) {
            $v->mobile('alternate_mobile', 'Alternate mobile must be a valid 10-digit number');
        }
        if ($data['email']) {
            $v->email('email', 'Invalid email address');
        }
        if ($data['pincode']) {
            $v->regex('pincode', '/^\d{6}$/', 'Pincode must be a valid 6-digit number');
        }
        if ($data['id_proof_last4']) {
            $v->regex('id_proof_last4', '/^\d{4}$/', 'ID proof must show the last 4 digits');
        }

        // Check duplicate mobile (excluding self)
        if ($data['mobile_number']) {
            $dupMobile = Borrower::queryOne(
                "SELECT id FROM borrowers WHERE society_id = :sid AND mobile_number = :mobile AND id != :id LIMIT 1",
                [':sid' => $societyId, ':mobile' => $data['mobile_number'], ':id' => $id]
            );
            if ($dupMobile) {
                $v->addError('mobile_number', 'A borrower with this mobile number is already registered.');
            }
        }

        // Check duplicate reference no (excluding self)
        if ($data['customer_reference_no']) {
            $dupRef = Borrower::queryOne(
                "SELECT id FROM borrowers WHERE society_id = :sid AND customer_reference_no = :ref AND id != :id LIMIT 1",
                [':sid' => $societyId, ':ref' => $data['customer_reference_no'], ':id' => $id]
            );
            if ($dupRef) {
                $v->addError('customer_reference_no', 'This customer reference number is already in use.');
            }
        }

        if (!$v->isValid()) {
            Session::set('_flash_error', 'Please resolve validation errors.');
            $this->view('borrowers.edit', [
                'title' => 'Edit Borrower - ' . $borrower['full_name'],
                'errors' => $v->getErrors(),
                'borrower' => array_merge($borrower, $data)
            ]);
            return;
        }

        Borrower::update((int)$id, $data);
        Logger::log('info', "Borrower updated: {$data['full_name']} (ID: {$id})", ['society_id' => $societyId]);

        $this->redirect('borrowers/' . $id, ['success' => 'Borrower details updated successfully.']);
    }

    /**
     * Show import form
     */
    public function showImport(): void
    {
        $this->view('borrowers.import', [
            'title' => 'Bulk Import Borrowers - Mahacred'
        ]);
    }

    /**
     * Process bulk import
     */
    public function processImport(): void
    {
        $this->validateCSRF();
        $societyId = $this->getSocietyId();

        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            $this->redirect('borrowers/import', ['error' => 'Please upload a valid CSV file.']);
        }

        $fileTmpPath = $_FILES['import_file']['tmp_name'];
        $fileName = $_FILES['import_file']['name'];
        $fileSize = $_FILES['import_file']['size'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExtension !== 'csv') {
            $this->redirect('borrowers/import', ['error' => 'Only CSV files are supported for import.']);
        }

        $handle = fopen($fileTmpPath, 'r');
        if (!$handle) {
            $this->redirect('borrowers/import', ['error' => 'Failed to open the uploaded file.']);
        }

        // Parse header
        $headers = fgetcsv($handle, 1000, ',');
        if (!$headers) {
            fclose($handle);
            $this->redirect('borrowers/import', ['error' => 'The uploaded file is empty.']);
        }

        // Clean headers (remove BOM if present, trim whitespace, convert to lowercase)
        $headers = array_map(function($h) {
            $h = preg_replace('/[\x{FEFF}\x{FFFE}]/u', '', $h);
            return strtolower(trim($h));
        }, $headers);

        // Required headers mapping
        $requiredHeaders = ['full_name', 'mobile_number'];
        $missing = [];
        foreach ($requiredHeaders as $req) {
            if (!in_array($req, $headers)) {
                $missing[] = $req;
            }
        }

        if (!empty($missing)) {
            fclose($handle);
            $this->redirect('borrowers/import', ['error' => 'Missing required columns: ' . implode(', ', $missing)]);
        }

        $successCount = 0;
        $failedCount = 0;
        $duplicatesCount = 0;
        $errors = [];
        $rowNumber = 1; // header is row 1

        while (($row = fgetcsv($handle, 1000, ',')) !== false) {
            $rowNumber++;
            
            // Map row to headers
            $rowData = [];
            foreach ($headers as $index => $header) {
                $rowData[$header] = isset($row[$index]) ? trim($row[$index]) : null;
            }

            // Skip empty rows
            if (empty($rowData['full_name']) && empty($rowData['mobile_number'])) {
                continue;
            }

            // Validation
            $fullName = $rowData['full_name'] ?? '';
            $mobile = $rowData['mobile_number'] ?? '';
            
            if (strlen($fullName) < 3) {
                $errors[] = "Row {$rowNumber}: Name must be at least 3 characters.";
                $failedCount++;
                continue;
            }

            if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
                $errors[] = "Row {$rowNumber}: Invalid mobile number '{$mobile}'.";
                $failedCount++;
                continue;
            }

            // Check duplicate mobile in same society
            $dupMobile = Borrower::queryOne(
                "SELECT id FROM borrowers WHERE society_id = :sid AND mobile_number = :mobile LIMIT 1",
                [':sid' => $societyId, ':mobile' => $mobile]
            );
            if ($dupMobile) {
                $duplicatesCount++;
                continue;
            }

            $customerRef = $rowData['customer_reference_no'] ?? null;
            if ($customerRef !== null && $customerRef !== '') {
                $dupRef = Borrower::queryOne(
                    "SELECT id FROM borrowers WHERE society_id = :sid AND customer_reference_no = :ref LIMIT 1",
                    [':sid' => $societyId, ':ref' => $customerRef]
                );
                if ($dupRef) {
                    $errors[] = "Row {$rowNumber}: Customer reference number '{$customerRef}' is already in use.";
                    $failedCount++;
                    continue;
                }
            }

            // Save record
            Borrower::create([
                'society_id' => $societyId,
                'full_name' => $fullName,
                'mobile_number' => $mobile,
                'alternate_mobile' => $rowData['alternate_mobile'] ?: null,
                'email' => $rowData['email'] ?: null,
                'address' => $rowData['address'] ?: null,
                'city' => $rowData['city'] ?: null,
                'district' => $rowData['district'] ?: null,
                'state' => $rowData['state'] ?: null,
                'pincode' => $rowData['pincode'] ?: null,
                'id_proof_type' => $rowData['id_proof_type'] ?: null,
                'id_proof_last4' => $rowData['id_proof_last4'] ?: null,
                'customer_reference_no' => $customerRef ?: null,
                'notes' => $rowData['notes'] ?: null,
                'status' => 'active',
                'created_by' => Session::get('admin_id')
            ]);

            $successCount++;
        }

        fclose($handle);

        Logger::log('info', "Bulk import borrowers completed: {$successCount} succeeded, {$duplicatesCount} duplicates skipped, {$failedCount} failed.", ['society_id' => $societyId]);

        $msg = "Import completed. Succeeded: {$successCount} | Duplicates skipped: {$duplicatesCount}";
        if ($failedCount > 0) {
            $msg .= " | Failed: {$failedCount}";
            Session::set('_flash_error', $msg);
            $this->view('borrowers.import', [
                'title' => 'Bulk Import Borrowers - Mahacred',
                'errors' => $errors
            ]);
        } else {
            $this->redirect('borrowers', ['success' => $msg]);
        }
    }
}
