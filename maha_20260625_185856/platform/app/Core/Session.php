<?php
namespace App\Core;

/**
 * Session Management
 */
class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $lifetime = (int)App::env('SESSION_LIFETIME', '3600');
            $name = App::env('SESSION_NAME', 'mahacred_sess');

            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Lax');
            ini_set('session.gc_maxlifetime', (string)$lifetime);

            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                ini_set('session.cookie_secure', '1');
            }

            session_name($name);
            session_start();
        }
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Get and remove a flash message
     */
    public static function flash(string $key): ?string
    {
        $flashKey = "_flash_{$key}";
        $value = $_SESSION[$flashKey] ?? null;
        unset($_SESSION[$flashKey]);
        return $value;
    }

    /**
     * Regenerate session ID (call after login)
     */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * Destroy session (call on logout)
     */
    public static function destroy(): void
    {
        session_unset();
        session_destroy();
    }
}
