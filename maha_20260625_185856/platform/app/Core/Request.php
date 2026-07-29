<?php
namespace App\Core;

/**
 * Input Sanitization & Request Helpers
 */
class Request
{
    /**
     * Get sanitized POST value
     */
    public static function input(string $key, $default = null)
    {
        if (!isset($_POST[$key])) return $default;
        $value = $_POST[$key];
        if (is_string($value)) {
            return trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
        }
        return $value;
    }

    /**
     * Get raw POST value (for password fields — no htmlspecialchars)
     */
    public static function raw(string $key, $default = null)
    {
        return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
    }

    /**
     * Get sanitized GET parameter
     */
    public static function query(string $key, $default = null)
    {
        if (!isset($_GET[$key])) return $default;
        return trim(htmlspecialchars($_GET[$key], ENT_QUOTES, 'UTF-8'));
    }

    /**
     * Get all POST data (sanitized)
     */
    public static function all(): array
    {
        $data = [];
        foreach ($_POST as $key => $value) {
            if ($key === '_csrf_token') continue;
            $data[$key] = is_string($value) ? trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8')) : $value;
        }
        return $data;
    }

    /**
     * Check if request is POST
     */
    public static function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /**
     * Check if request is AJAX
     */
    public static function isAjax(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Get uploaded file info
     */
    public static function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }

    /**
     * Get client IP address
     */
    public static function ip(): string
    {
        return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Get User Agent
     */
    public static function userAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }
}
