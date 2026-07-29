<?php
namespace App\Models;
use App\Core\Model;

class MandateEvent extends Model
{
    protected static string $table = 'mandate_events';
    protected static function hasSocietyId(): bool { return false; }
}
