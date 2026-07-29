<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Core\Logger;
use App\Models\Admin;

class AuthController extends Controller
{
    /**
     * Show login page
     */
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }
        $this->view('auth.login', ['title' => 'Login - Mahacred'], 'auth');
    }

    /**
     * Handle login submission
     */
    public function login(): void
    {
        $this->validateCSRF();

        $email = trim($this->input('email', ''));
        $password = $this->input('password', '');

        $v = new Validator(['email' => $email, 'password' => $password]);
        $v->required('email', 'Email is required')
          ->email('email', 'Invalid email address')
          ->required('password', 'Password is required');

        if (!$v->isValid()) {
            Session::set('_flash_error', 'Invalid validation errors.');
            $this->redirect('login', ['errors' => $v->getErrors()]);
        }

        $result = Auth::attempt($email, $password);

        if ($result['success']) {
            Logger::log('info', "Admin logged in successfully: {$email}", ['admin_id' => $result['user']['id']]);
            $this->redirect('dashboard', ['success' => 'Welcome back!']);
        } else {
            Logger::log('warning', "Failed login attempt: {$email}. Reason: {$result['message']}");
            $this->redirect('login', ['error' => $result['message']]);
        }
    }

    /**
     * Handle logout
     */
    public function logout(): void
    {
        $this->validateCSRF();
        
        $user = Auth::user();
        if ($user) {
            Logger::log('info', "Admin logged out: {$user['email']}", ['admin_id' => $user['id']]);
        }

        Auth::logout();
        $this->redirect('login', ['success' => 'You have been logged out.']);
    }

    /**
     * Show forgot password page
     */
    public function showForgotPassword(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }
        $this->view('auth.forgot-password', ['title' => 'Forgot Password - Mahacred'], 'auth');
    }

    /**
     * Handle forgot password link generation
     */
    public function sendResetLink(): void
    {
        $this->validateCSRF();
        
        $email = trim($this->input('email', ''));
        
        $v = new Validator(['email' => $email]);
        $v->required('email', 'Email is required')->email('email', 'Invalid email format');

        if (!$v->isValid()) {
            $this->redirect('forgot-password', ['errors' => $v->getErrors()]);
        }

        $admin = Admin::findByEmail($email);
        if (!$admin) {
            // Secure behavior: Do not reveal that email does not exist
            $this->redirect('forgot-password', ['success' => 'If the email exists, a reset link will be sent.']);
        }

        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

        // Save token to admin
        Admin::update($admin['id'], [
            'reset_token' => $token,
            'reset_token_expires' => $expires
        ]);

        Logger::log('info', "Password reset token generated for: {$email}");

        // In a real system we would send an email here.
        // For development/mock, we can log the link to audit trail and display a flash message.
        $resetLink = $_ENV['APP_URL'] . "/reset-password?token=" . $token;
        Session::set('_flash_info', "DEVELOPMENT MOCK: Reset link is: " . $resetLink);

        $this->redirect('forgot-password', ['success' => 'If the email exists, a reset link will be sent.']);
    }
}
