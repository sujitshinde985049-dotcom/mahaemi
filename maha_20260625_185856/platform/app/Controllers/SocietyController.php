<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Core\Session;
use App\Core\Logger;
use App\Models\Society;
use App\Models\Admin;

class SocietyController extends Controller
{
    public function __construct()
    {
        $this->requireSuperAdmin();
    }

    /**
     * Display a listing of societies
     */
    public function index(): void
    {
        $term = trim($this->query('search', ''));
        $db = \App\Core\App::db();
        
        if (!empty($term)) {
            $stmt = $db->prepare("SELECT s.*, 
                                    (SELECT COUNT(*) FROM borrowers b WHERE b.society_id = s.id) as borrower_count,
                                    (SELECT COUNT(*) FROM loans l WHERE l.society_id = s.id) as loan_count
                                  FROM societies s 
                                  WHERE s.name LIKE ? OR s.code LIKE ? 
                                  ORDER BY s.id DESC");
            $stmt->execute(["%{$term}%", "%{$term}%"]);
        } else {
            $stmt = $db->prepare("SELECT s.*, 
                                    (SELECT COUNT(*) FROM borrowers b WHERE b.society_id = s.id) as borrower_count,
                                    (SELECT COUNT(*) FROM loans l WHERE l.society_id = s.id) as loan_count
                                  FROM societies s 
                                  ORDER BY s.id DESC");
            $stmt->execute();
        }

        $societies = $stmt->fetchAll();

        $this->view('societies.index', [
            'title' => 'Manage Societies - Mahacred',
            'societies' => $societies,
            'search' => $term
        ]);
    }

    /**
     * Show the form for creating a new society
     */
    public function create(): void
    {
        $this->view('societies.create', [
            'title' => 'Create Society - Mahacred'
        ]);
    }

    /**
     * Store a newly created society
     */
    public function store(): void
    {
        $this->validateCSRF();

        $data = [
            'code' => trim($this->input('code', '')),
            'name' => trim($this->input('name', '')),
            'legal_name' => trim($this->input('legal_name', '')),
            'registration_number' => trim($this->input('registration_number', '')),
            'institution_type' => $this->input('institution_type', 'cooperative'),
            'address' => trim($this->input('address', '')),
            'city' => trim($this->input('city', '')),
            'district' => trim($this->input('district', '')),
            'state' => trim($this->input('state', '')),
            'pincode' => trim($this->input('pincode', '')),
            'contact_person' => trim($this->input('contact_person', '')),
            'contact_phone' => trim($this->input('contact_phone', '')),
            'contact_email' => trim($this->input('contact_email', '')),
            'phonepe_merchant_id' => trim($this->input('phonepe_merchant_id', '')),
            'status' => 'active',
            'activated_at' => date('Y-m-d H:i:s')
        ];

        $v = new Validator($data);
        $v->required('code', 'Society Code is required')
          ->alphaNum('code', 'Code must be alphanumeric')
          ->required('name', 'Society Name is required')
          ->required('contact_email', 'Contact Email is required')
          ->email('contact_email', 'Invalid email address')
          ->required('contact_phone', 'Contact Phone is required')
          ->required('phonepe_merchant_id', 'PhonePe Merchant ID is required');

        // Check unique code
        $existing = Society::findByCode($data['code']);
        if ($existing) {
            $v->addError('code', 'Society code is already registered.');
        }

        if (!$v->isValid()) {
            Session::set('_flash_error', 'Please resolve validation errors.');
            $this->view('societies.create', [
                'title' => 'Create Society - Mahacred',
                'errors' => $v->getErrors(),
                'data' => $data
            ]);
            return;
        }

        $societyId = Society::create($data);

        // Also create a default administrator for this society
        $adminName = trim($this->input('admin_name', ''));
        $adminEmail = trim($this->input('admin_email', ''));
        $adminPhone = trim($this->input('admin_phone', ''));
        $adminPassword = $this->input('admin_password', '');

        $vAdmin = new Validator([
            'name' => $adminName,
            'email' => $adminEmail,
            'phone' => $adminPhone,
            'password' => $adminPassword
        ]);
        
        $vAdmin->required('name', 'Admin Name is required')
               ->required('email', 'Admin Email is required')
               ->email('email', 'Invalid admin email address')
               ->required('phone', 'Admin Mobile is required')
               ->required('password', 'Admin Password is required');

        if (!$vAdmin->isValid()) {
            // Delete created society if admin creation fails
            Society::delete($societyId);
            Session::set('_flash_error', 'Invalid society admin configuration.');
            $this->view('societies.create', [
                'title' => 'Create Society - Mahacred',
                'errors' => $vAdmin->getErrors(),
                'data' => $data
            ]);
            return;
        }

        // Check if admin email exists globally
        $existingAdmin = Admin::findByEmail($adminEmail);
        if ($existingAdmin) {
            Society::delete($societyId);
            Session::set('_flash_error', 'Admin email is already registered.');
            $this->view('societies.create', [
                'title' => 'Create Society - Mahacred',
                'errors' => ['admin_email' => ['Email is already registered.']],
                'data' => $data
            ]);
            return;
        }

        // Create Admin
        Admin::create([
            'society_id' => $societyId,
            'role' => 'society_admin',
            'full_name' => $adminName,
            'email' => $adminEmail,
            'mobile' => $adminPhone,
            'password_hash' => password_hash($adminPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            'is_active' => 1
        ]);

        Logger::log('info', "Society created: {$data['name']} (ID: {$societyId}) with default admin: {$adminEmail}");

        $this->redirect('societies', ['success' => 'Society and Administrator created successfully.']);
    }

    /**
     * Show a society detail and its admins
     */
    public function show(string $id): void
    {
        $society = Society::findById((int)$id);
        if (!$society) {
            $this->redirect('societies', ['error' => 'Society not found.']);
        }

        $db = \App\Core\App::db();
        $stmt = $db->prepare("SELECT * FROM admins WHERE society_id = ?");
        $stmt->execute([$id]);
        $admins = $stmt->fetchAll();

        $this->view('societies.show', [
            'title' => 'Society Details - ' . $society['name'],
            'society' => $society,
            'admins' => $admins
        ]);
    }

    /**
     * Edit society configuration
     */
    public function edit(string $id): void
    {
        $society = Society::findById((int)$id);
        if (!$society) {
            $this->redirect('societies', ['error' => 'Society not found.']);
        }

        $this->view('societies.edit', [
            'title' => 'Edit Society - ' . $society['name'],
            'society' => $society
        ]);
    }

    /**
     * Update society info
     */
    public function update(string $id): void
    {
        $this->validateCSRF();
        
        $society = Society::findById((int)$id);
        if (!$society) {
            $this->redirect('societies', ['error' => 'Society not found.']);
        }

        $data = [
            'name' => trim($this->input('name', '')),
            'legal_name' => trim($this->input('legal_name', '')),
            'registration_number' => trim($this->input('registration_number', '')),
            'institution_type' => $this->input('institution_type', 'cooperative'),
            'address' => trim($this->input('address', '')),
            'city' => trim($this->input('city', '')),
            'district' => trim($this->input('district', '')),
            'state' => trim($this->input('state', '')),
            'pincode' => trim($this->input('pincode', '')),
            'contact_person' => trim($this->input('contact_person', '')),
            'contact_phone' => trim($this->input('contact_phone', '')),
            'contact_email' => trim($this->input('contact_email', '')),
            'phonepe_merchant_id' => trim($this->input('phonepe_merchant_id', '')),
        ];

        $v = new Validator($data);
        $v->required('name', 'Society Name is required')
          ->required('contact_email', 'Contact Email is required')
          ->email('contact_email', 'Invalid email address')
          ->required('contact_phone', 'Contact Phone is required')
          ->required('phonepe_merchant_id', 'PhonePe Merchant ID is required');

        if (!$v->isValid()) {
            Session::set('_flash_error', 'Please resolve validation errors.');
            $this->view('societies.edit', [
                'title' => 'Edit Society - ' . $society['name'],
                'errors' => $v->getErrors(),
                'society' => array_merge($society, $data)
            ]);
            return;
        }

        Society::update((int)$id, $data);
        Logger::log('info', "Society updated: {$data['name']} (ID: {$id})");

        $this->redirect('societies/' . $id, ['success' => 'Society updated successfully.']);
    }

    /**
     * Toggle status (active/suspended/inactive)
     */
    public function toggleStatus(string $id): void
    {
        $this->validateCSRF();
        
        $society = Society::findById((int)$id);
        if (!$society) {
            $this->json(['success' => false, 'message' => 'Society not found.'], 404);
        }

        $newStatus = $society['status'] === 'active' ? 'suspended' : 'active';
        $updateData = ['status' => $newStatus];
        
        if ($newStatus === 'suspended') {
            $updateData['suspended_at'] = date('Y-m-d H:i:s');
        } else {
            $updateData['activated_at'] = date('Y-m-d H:i:s');
        }

        Society::update((int)$id, $updateData);
        Logger::log('info', "Society status changed from {$society['status']} to {$newStatus} (ID: {$id})");

        $this->json([
            'success' => true,
            'message' => "Society has been " . ($newStatus === 'active' ? 'activated' : 'suspended') . "."
        ]);
    }
}
