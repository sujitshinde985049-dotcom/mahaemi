<?php
namespace App\Models;
use App\Core\Model;

class Loan extends Model
{
    protected static string $table = 'loans';

    public static function getByBorrower(int $borrowerId, int $societyId): array
    {
        return self::query(
            "SELECT * FROM loans WHERE borrower_id = :bid AND society_id = :sid ORDER BY created_at DESC",
            [':bid' => $borrowerId, ':sid' => $societyId]
        );
    }

    public static function getActiveWithBorrower(int $societyId, int $limit = 50, int $offset = 0): array
    {
        return self::query(
            "SELECT l.*, b.full_name as borrower_name, b.mobile_number as borrower_mobile,
                    m.status as mandate_status, m.id as mandate_id
             FROM loans l
             JOIN borrowers b ON b.id = l.borrower_id
             LEFT JOIN mandates m ON m.loan_id = l.id AND m.status = 'ACTIVE'
             WHERE l.society_id = :sid
             ORDER BY l.created_at DESC LIMIT {$limit} OFFSET {$offset}",
            [':sid' => $societyId]
        );
    }

    public static function updateInstallmentCounts(int $loanId): void
    {
        $db = self::db();
        $paid = self::queryOne("SELECT COUNT(*) as cnt FROM emi_schedules WHERE loan_id = :lid AND status = 'paid'", [':lid' => $loanId]);
        $overdue = self::queryOne("SELECT COUNT(*) as cnt FROM emi_schedules WHERE loan_id = :lid AND status = 'overdue'", [':lid' => $loanId]);
        $loan = self::find($loanId);
        if ($loan) {
            $paidCount = (int)($paid['cnt'] ?? 0);
            $overdueCount = (int)($overdue['cnt'] ?? 0);
            $pending = $loan['total_installments'] - $paidCount;
            self::update($loanId, [
                'paid_installments' => $paidCount,
                'pending_installments' => max(0, $pending),
                'overdue_installments' => $overdueCount,
            ]);
            // Auto-close loan if all EMIs paid
            if ($paidCount >= $loan['total_installments']) {
                self::update($loanId, ['status' => 'closed', 'outstanding_amount' => 0]);
            }
        }
    }
}
