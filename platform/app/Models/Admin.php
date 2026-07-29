<?php
namespace App\Models;
use App\Core\Model;

class Admin extends Model
{
    protected static string $table = 'admins';

    public static function findByEmail(string $email): ?array
    {
        return self::queryOne("SELECT * FROM admins WHERE email = :email", [':email' => $email]);
    }

    public static function createAdmin(array $data): int
    {
        $data['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        unset($data['password']);
        return self::create($data);
    }

    protected static function hasSocietyId(): bool { return true; }
}
