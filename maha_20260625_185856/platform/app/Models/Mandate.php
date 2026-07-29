<?php
namespace App\Models;
use App\Core\Model;

class Mandate extends Model
{
    protected static string $table = 'mandates';

    public static function getActiveMandateForLoan(int $loanId): ?array
    {
        return self::queryOne("SELECT * FROM mandates WHERE loan_id = :lid AND status = 'ACTIVE' LIMIT 1", [':lid' => $loanId]);
    }

    public static function getByLoan(int $loanId): array
    {
        return self::query("SELECT * FROM mandates WHERE loan_id = :lid ORDER BY created_at DESC", [':lid' => $loanId]);
    }

    public static function getWithBorrowerAndLoan(int $societyId, int $limit = 50, int $offset = 0): array
    {
        return self::query(
            "SELECT m.*, b.full_name as borrower_name, b.mobile_number, l.loan_account_number, l.emi_amount
             FROM mandates m
             JOIN borrowers b ON b.id = m.borrower_id
             JOIN loans l ON l.id = m.loan_id
             WHERE m.society_id = :sid
             ORDER BY m.created_at DESC LIMIT {$limit} OFFSET {$offset}",
            [':sid' => $societyId]
        );
    }

    public static function getPendingForSync(): array
    {
        return self::query(
            "SELECT m.*, s.phonepe_merchant_id FROM mandates m
             JOIN societies s ON s.id = m.society_id
             WHERE m.status IN ('CREATED','PENDING')
             AND m.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)"
        );
    }

    public static function findByMerchantSubId(string $merchantSubId): ?array
    {
        return self::queryOne("SELECT * FROM mandates WHERE merchant_subscription_id = :msid", [':msid' => $merchantSubId]);
    }
}
