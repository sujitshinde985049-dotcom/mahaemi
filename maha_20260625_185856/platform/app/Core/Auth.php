<?php
namespace App\Core;

/**
 * Authentication Guard
 */
class Auth
{
    /**
     * Attempt login with email and password
     */
    public static function attempt(string $email, string $password): array
    {
        $db = App::db();
        $stmt = $db->prepare("SELECT * FROM admins WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $admin = $stmt->fetch();

        if (!$admin) {
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        // Check if account is locked
        if ($admin['locked_until'] && strtotime($admin['locked_until']) > time()) {
            $remaining = ceil((strtotime($admin['locked_until']) - time()) / 60);
            return ['success' => false, 'message' => "Account locked. Try again in {$remaining} minutes."];
        }

        // Check if account is active
        if (!$admin['is_active']) {
            return ['success' => false, 'message' => 'Account is deactivated. Contact administrator.'];
        }

        // Verify password
        if (!password_verify($password, $admin['password_hash'])) {
            // Increment failed attempts
            $attempts = $admin['failed_attempts'] + 1;
            $maxAttempts = (int)App::env('MAX_LOGIN_ATTEMPTS', '5');
            $lockoutDuration = (int)App::env('LOCKOUT_DURATION', '900');

            $updateData = ['failed_attempts' => $attempts];
            if ($attempts >= $maxAttempts) {
                $updateData['locked_until'] = date('Y-m-d H:i:s', time() + $lockoutDuration);
            }

            $sets = [];
            $params = [':id' => $admin['id']];
            foreach ($updateData as $k => $v) {
                $sets[] = "`{$k}` = :{$k}";
                $params[":{$k}"] = $v;
            }
            $db->prepare("UPDATE admins SET " . implode(', ', $sets) . " WHERE id = :id")->execute($params);

            $remaining = $maxAttempts - $attempts;
            if ($remaining > 0) {
                return ['success' => false, 'message' => "Invalid password. {$remaining} attempts remaining."];
            }
            return ['success' => false, 'message' => 'Account locked due to too many failed attempts.'];
        }

        // Check if society is active (for society admins)
        if ($admin['society_id']) {
            $stmt = $db->prepare("SELECT status FROM societies WHERE id = :id");
            $stmt->execute([':id' => $admin['society_id']]);
            $society = $stmt->fetch();
            if (!$society || $society['status'] !== 'active') {
                return ['success' => false, 'message' => 'Your society account is suspended or inactive.'];
            }
        }

        // Success — reset failed attempts, update login info
        $db->prepare("UPDATE admins SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW(), last_login_ip = :ip WHERE id = :id")
           ->execute([':ip' => $_SERVER['REMOTE_ADDR'] ?? '', ':id' => $admin['id']]);

        // Set session
        Session::regenerate();
        Session::set('admin_id', $admin['id']);
        Session::set('admin_role', $admin['role']);
        Session::set('admin_name', $admin['full_name']);
        Session::set('admin_email', $admin['email']);
        Session::set('society_id', $admin['society_id']);

        // Set global scope for society admins
        if ($admin['society_id']) {
            Model::setGlobalScope('society_id', (int)$admin['society_id']);
        }

        // Audit log
        Logger::audit('auth.login', 'admin', $admin['id']);

        return ['success' => true, 'message' => 'Login successful.', 'admin' => $admin, 'user' => $admin];
    }

    /**
     * Logout
     */
    public static function logout(): void
    {
        $adminId = Session::get('admin_id');
        if ($adminId) {
            Logger::audit('auth.logout', 'admin', $adminId);
        }
        Session::destroy();
    }

    /**
     * Check if user is logged in
     */
    public static function check(): bool
    {
        return Session::has('admin_id');
    }

    /**
     * Get current user data
     */
    public static function user(): ?array
    {
        if (!self::check()) return null;

        return [
            'id'         => Session::get('admin_id'),
            'role'       => Session::get('admin_role'),
            'full_name'  => Session::get('admin_name'),
            'email'      => Session::get('admin_email'),
            'society_id' => Session::get('society_id'),
        ];
    }

    /**
     * Get current admin ID
     */
    public static function id(): ?int
    {
        return Session::get('admin_id');
    }

    /**
     * Check if current user is super admin
     */
    public static function isSuperAdmin(): bool
    {
        return Session::get('admin_role') === 'super_admin';
    }

    /**
     * Check if current user is society admin
     */
    public static function isSocietyAdmin(): bool
    {
        return Session::get('admin_role') === 'society_admin';
    }

    /**
     * Get current society ID (null for super admin)
     */
    public static function societyId(): ?int
    {
        return Session::get('society_id');
    }
}
