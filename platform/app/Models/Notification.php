<?php
namespace App\Models;
use App\Core\Model;

class Notification extends Model
{
    protected static string $table = 'notifications';

    public static function getUnread(int $adminId, int $limit = 10): array
    {
        return self::query(
            "SELECT * FROM notifications WHERE admin_id = :aid AND is_read = 0 ORDER BY created_at DESC LIMIT {$limit}",
            [':aid' => $adminId]
        );
    }

    public static function countUnread(int $adminId): int
    {
        $r = self::queryOne("SELECT COUNT(*) as cnt FROM notifications WHERE admin_id = :aid AND is_read = 0", [':aid' => $adminId]);
        return (int)($r['cnt'] ?? 0);
    }
}
