<?php
namespace App\Models;
use App\Core\Model;

class WebhookLog extends Model
{
    protected static string $table = 'webhook_logs';
    protected static function hasSocietyId(): bool { return false; }
}
