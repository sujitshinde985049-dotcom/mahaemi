<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Core\Session;
use App\Core\Logger;
use App\Models\Admin;
use App\Models\Society;

class SettingsController extends Controller
{
    public function __construct()
    {
        $this->requireAuth();
    }

    /**
     * Show general settings (society credentials / configs)
     */
    public function index(): void
    {
        $user = \App\Core\Auth::user();
        $societyId = $this->getSocietyId();

        if ($user['role'] === 'super_admin') {
            // Super admins see global system parameters
            $db = \App\Core\App::db();
            $stmt = $db->query("SELECT * FROM settings WHERE society_id IS NULL");
            $settings = $stmt->fetchAll();

            $this->view('settings.system', [
                'title' => 'System Settings - Mahacred',
                'settings' => $settings
            ]);
        } else {
            // Society admins see their own society PhonePe parameters
            $society = Society::findById($societyId);
            $this->view('settings.system', [
                'title' => 'Institution Settings - Mahacred',
                'society' => $society
            ]);
        }
    }

    /**
     * Update settings
     */
    public function update(): void
    {
        $this->validateCSRF();
        $user = \App\Core\Auth::user();
        $societyId = $this->getSocietyId();

        if ($user['role'] === 'super_admin') {
            $inputs = $_POST['settings'] ?? [];
            $db = \App\Core\App::db();

            foreach ($inputs as $key => $value) {
                $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ? AND society_id IS NULL");
                $stmt->execute([trim($value), $key]);
            }
            
            Logger::log('info', "Global system settings updated by Admin ID: {$user['id']}");
            $this->redirect('settings', ['success' => 'System settings updated successfully.']);
        } else {
            // Update society settings
            $phonepeMid = trim($this->input('phonepe_merchant_id', ''));
            $phonepeCallback = trim($this->input('phonepe_callback_url', ''));

            $v = new Validator([
                'phonepe_merchant_id' => $phonepeMid,
                'phonepe_callback_url' => $phonepeCallback
            ]);

            $v->required('phonepe_merchant_id', 'PhonePe Merchant ID is required');

            if ($phonepeCallback !== '') {
                $v->url('phonepe_callback_url', 'Invalid PhonePe callback URL format');
            }

            if (!$v->isValid()) {
                $society = Society::findById($societyId);
                Session::set('_flash_error', 'Please resolve validation errors.');
                $this->view('settings.system', [
                    'title' => 'Institution Settings - Mahacred',
                    'errors' => $v->getErrors(),
                    'society' => array_merge($society, [
                        'phonepe_merchant_id' => $phonepeMid,
                        'phonepe_callback_url' => $phonepeCallback
                    ])
                ]);
                return;
            }

            Society::update($societyId, [
                'phonepe_merchant_id' => $phonepeMid,
                'phonepe_callback_url' => $phonepeCallback ?: null
            ]);

            Logger::log('info', "PhonePe credentials updated for Society ID: {$societyId}");
            $this->redirect('settings', ['success' => 'Institution settings updated successfully.']);
        }
    }

    /**
     * View user profile settings
     */
    public function profile(): void
    {
        $user = \App\Core\Auth::user();
        // Fetch fresh database profile
        $admin = Admin::findById($user['id']);

        $this->view('settings.profile', [
            'title' => 'My Profile - Mahacred',
            'admin' => $admin
        ]);
    }

    /**
     * Update user profile settings
     */
    public function updateProfile(): void
    {
        $this->validateCSRF();
        $user = \App\Core\Auth::user();
        $adminId = $user['id'];

        $fullName = trim($this->input('full_name', ''));
        $email = trim($this->input('email', ''));
        $mobile = trim($this->input('mobile', ''));
        $currentPassword = $this->input('current_password', '');
        $newPassword = $this->input('new_password', '');
        $confirmPassword = $this->input('confirm_password', '');

        $data = [
            'full_name' => $fullName,
            'email' => $email,
            'mobile' => $mobile
        ];

        $v = new Validator($data);
        $v->required('full_name', 'Full Name is required')
          ->min('full_name', 3, 'Full Name must be at least 3 characters')
          ->required('email', 'Email is required')
          ->email('email', 'Invalid email format')
          ->required('mobile', 'Mobile is required')
          ->mobile('mobile', 'Mobile must be a valid 10-digit number');

        // If trying to change password
        if ($newPassword !== '') {
            $v->required('current_password', 'Current Password is required')
              ->min('new_password', 6, 'New Password must be at least 6 characters')
              ->required('confirm_password', 'Password confirmation is required');
            
            if ($newPassword !== $confirmPassword) {
                $v->addError('confirm_password', 'Confirm password does not match new password.');
            }

            // Verify current password
            $admin = Admin::findById($adminId);
            if (!password_verify($currentPassword, $admin['password_hash'])) {
                $v->addError('current_password', 'Incorrect current password.');
            }
        }

        // Check if email already in use by another admin
        $existing = Admin::findByEmail($email);
        if ($existing && (int)$existing['id'] !== $adminId) {
            $v->addError('email', 'This email address is already in use.');
        }

        if (!$v->isValid()) {
            Session::set('_flash_error', 'Please resolve validation errors.');
            $this->view('settings.profile', [
                'title' => 'My Profile - Mahacred',
                'errors' => $v->getErrors(),
                'admin' => array_merge($user, $data)
            ]);
            return;
        }

        $updateData = [
            'full_name' => $fullName,
            'email' => $email,
            'mobile' => $mobile
        ];

        if ($newPassword !== '') {
            $updateData['password_hash'] = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
            $updateData['password_changed_at'] = date('Y-m-d H:i:s');
        }

        Admin::update($adminId, $updateData);

        // Update active session values
        $_SESSION['admin_name'] = $fullName;
        $_SESSION['admin_email'] = $email;

        Logger::log('info', "Profile settings updated for Admin ID: {$adminId}");

        $this->redirect('settings/profile', ['success' => 'Profile updated successfully.']);
    }
}
