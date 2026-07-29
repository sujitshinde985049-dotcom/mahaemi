<?php
namespace App\Core;

/**
 * CSRF Token Protection
 */
class CSRF
{
    /**
     * Generate or retrieve the current CSRF token
     */
    public static function token(): string
    {
        $token = Session::get('_csrf_token');
        $timestamp = Session::get('_csrf_timestamp');
        $lifetime = (int)App::env('CSRF_TOKEN_LIFETIME', '3600');

        if (!$token || !$timestamp || (time() - $timestamp > $lifetime)) {
            $token = bin2hex(random_bytes(32));
            Session::set('_csrf_token', $token);
            Session::set('_csrf_timestamp', time());
        }

        return $token;
    }

    /**
     * Validate a submitted token
     */
    public static function validate(string $submittedToken): bool
    {
        $storedToken = Session::get('_csrf_token');
        if (!$storedToken || !$submittedToken) return false;
        return hash_equals($storedToken, $submittedToken);
    }

    /**
     * Generate hidden input HTML
     */
    public static function field(): string
    {
        $token = self::token();
        return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}
