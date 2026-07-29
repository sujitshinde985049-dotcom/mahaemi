<?php
namespace App\Models;
use App\Core\Model;

class Society extends Model
{
    protected static string $table = 'societies';

    public static function findByCode(string $code): ?array
    {
        return self::queryOne("SELECT * FROM societies WHERE code = :code", [':code' => $code]);
    }

    public static function getActive(): array
    {
        return self::query("SELECT * FROM societies WHERE status = 'active' ORDER BY name ASC");
    }

    protected static function hasSocietyId(): bool { return false; }
}
