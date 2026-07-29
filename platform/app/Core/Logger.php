<?php
namespace App\Core;

/**
 * Logger — file logs + audit DB entries
 */
class Logger
{
    /**
     * Write to application log file
     */
    public static function log(string $level, string $message, array $context = []): void
    {
        $logDir = STORAGE_PATH . '/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0750, true);
        }

        $date = date('Y-m-d');
        $time = date('Y-m-d H:i:s');
        $logFile = "{$logDir}/app-{$date}.log";

        $contextStr = !empty($context) ? ' ' . json_encode(self::sanitizeContext($context)) : '';
        $entry = "[{$time}] [{$level}] {$message}{$contextStr}" . PHP_EOL;

        file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('INFO', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('ERROR', $message, $context);
    }

    public static function warn(string $message, array $context = []): void
    {
        self::log('WARN', $message, $context);
    }

    /**
     * Write audit log to database
     */
    public static function audit(string $action, string $entityType = null, int $entityId = null, array $oldValues = null, array $newValues = null): void
    {
        try {
            $db = App::db();
            $stmt = $db->prepare("INSERT INTO audit_logs (admin_id, society_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent) VALUES (:admin_id, :society_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip, :ua)");
            $stmt->execute([
                ':admin_id'    => Auth::id(),
                ':society_id'  => Auth::societyId(),
                ':action'      => $action,
                ':entity_type' => $entityType,
                ':entity_id'   => $entityId,
                ':old_values'  => $oldValues ? json_encode(self::sanitizeContext($oldValues)) : null,
                ':new_values'  => $newValues ? json_encode(self::sanitizeContext($newValues)) : null,
                ':ip'          => Request::ip(),
                ':ua'          => substr(Request::userAgent(), 0, 500),
            ]);
        } catch (\Exception $e) {
            self::error('Failed to write audit log: ' . $e->getMessage());
        }
    }

    /**
     * Remove sensitive fields from context before logging
     */
    private static function sanitizeContext(array $context): array
    {
        $sensitiveKeys = ['password', 'password_hash', 'client_secret', 'access_token', 'token', 'secret'];
        foreach ($context as $key => $value) {
            if (in_array(strtolower($key), $sensitiveKeys)) {
                $context[$key] = '***REDACTED***';
            } elseif (is_array($value)) {
                $context[$key] = self::sanitizeContext($value);
            }
        }
        return $context;
    }
}
