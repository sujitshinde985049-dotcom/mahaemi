<?php
namespace App\Models;
use App\Core\Model;

class PaymentTransaction extends Model
{
    protected static string $table = 'payment_transactions';

    public static function findByMerchantTxnId(string $txnId): ?array
    {
        return self::queryOne("SELECT * FROM payment_transactions WHERE merchant_transaction_id = :tid", [':tid' => $txnId]);
    }

    public static function getRecentBySociety(int $societyId, int $limit = 50): array
    {
        return self::query(
            "SELECT pt.*, b.full_name as borrower_name, l.loan_account_number, e.installment_number, e.due_date
             FROM payment_transactions pt
             JOIN borrowers b ON b.id = pt.borrower_id
             JOIN loans l ON l.id = pt.loan_id
             JOIN emi_schedules e ON e.id = pt.emi_schedule_id
             WHERE pt.society_id = :sid
             ORDER BY pt.created_at DESC LIMIT {$limit}",
            [':sid' => $societyId]
        );
    }

    public static function getFailedForRetry(): array
    {
        $maxAttempts = (int)(\App\Core\App::env('EMI_RETRY_MAX_ATTEMPTS', '3'));
        return self::query(
            "SELECT pt.*, m.merchant_subscription_id, m.merchant_id
             FROM payment_transactions pt
             JOIN mandates m ON m.id = pt.mandate_id
             WHERE pt.status IN ('notify_failed','failed')
             AND pt.attempt_count < :max
             AND (pt.next_retry_at IS NULL OR pt.next_retry_at <= NOW())",
            [':max' => $maxAttempts]
        );
    }
}
