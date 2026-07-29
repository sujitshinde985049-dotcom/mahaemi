<?php
namespace App\Models;
use App\Core\Model;

class PaymentAttempt extends Model
{
    protected static string $table = 'payment_attempts';
    protected static function hasSocietyId(): bool { return false; }
}
