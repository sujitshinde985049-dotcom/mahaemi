<?php
namespace App\Models;
use App\Core\Model;

class ApiLog extends Model
{
    protected static string $table = 'api_logs';
    protected static function hasSocietyId(): bool { return false; }
}
