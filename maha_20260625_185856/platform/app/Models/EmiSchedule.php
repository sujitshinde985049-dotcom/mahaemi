<?php
namespace App\Models;
use App\Core\Model;

class EmiSchedule extends Model
{
    protected static string $table = 'emi_schedules';

    public static function getByLoan(int $loanId): array
    {
        return self::query("SELECT * FROM emi_schedules WHERE loan_id = :lid ORDER BY installment_number ASC", [':lid' => $loanId]);
    }

    public static function getDueToday(int $societyId): array
    {
        return self::query(
            "SELECT e.*, b.full_name as borrower_name, b.mobile_number, l.loan_account_number
             FROM emi_schedules e
             JOIN borrowers b ON b.id = e.borrower_id
             JOIN loans l ON l.id = e.loan_id
             WHERE e.society_id = :sid AND e.due_date = CURDATE() AND e.status IN ('due','notified','collection_initiated','failed')
             ORDER BY e.borrower_id",
            [':sid' => $societyId]
        );
    }

    public static function getDueForNotify(int $daysBefore = 2): array
    {
        $targetDate = date('Y-m-d', strtotime("+{$daysBefore} days"));
        return self::query(
            "SELECT e.*, l.society_id, m.merchant_subscription_id, m.merchant_id, m.id as mandate_id
             FROM emi_schedules e
             JOIN loans l ON l.id = e.loan_id
             JOIN mandates m ON m.loan_id = e.loan_id AND m.status = 'ACTIVE'
             WHERE e.due_date = :target AND e.status = 'upcoming'",
            [':target' => $targetDate]
        );
    }

    public static function getDueForExecution(): array
    {
        return self::query(
            "SELECT e.*, l.society_id, m.merchant_subscription_id, m.merchant_id, m.id as mandate_id
             FROM emi_schedules e
             JOIN loans l ON l.id = e.loan_id
             JOIN mandates m ON m.loan_id = e.loan_id AND m.status = 'ACTIVE'
             WHERE e.due_date = CURDATE() AND e.status = 'notified'"
        );
    }

    public static function getTodayStats(int $societyId): array
    {
        $row = self::queryOne(
            "SELECT
                COUNT(*) as total_due,
                SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as success_count,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count,
                SUM(CASE WHEN status = 'paid' THEN paid_amount ELSE 0 END) as collected_amount
             FROM emi_schedules
             WHERE society_id = :sid AND due_date = CURDATE()",
            [':sid' => $societyId]
        );
        return $row ?: ['total_due' => 0, 'success_count' => 0, 'failed_count' => 0, 'collected_amount' => 0];
    }

    /**
     * Generate EMI schedule for a loan
     */
    public static function generateSchedule(array $loan): int
    {
        $count = 0;
        $startDate = new \DateTime($loan['start_date']);
        $emiAmount = (float)$loan['emi_amount'];
        $dueDay = (int)$loan['due_day'];

        for ($i = 1; $i <= $loan['total_installments']; $i++) {
            if ($loan['frequency'] === 'monthly') {
                $dueDate = clone $startDate;
                $dueDate->modify('+' . ($i - 1) . ' months');
                // Set due day (capped at 28)
                $day = min($dueDay, 28);
                $dueDate->setDate((int)$dueDate->format('Y'), (int)$dueDate->format('m'), $day);
            } elseif ($loan['frequency'] === 'weekly') {
                $dueDate = clone $startDate;
                $dueDate->modify('+' . (($i - 1) * 7) . ' days');
            } elseif ($loan['frequency'] === 'daily') {
                $dueDate = clone $startDate;
                $dueDate->modify('+' . ($i - 1) . ' days');
            } else {
                $dueDate = clone $startDate;
                $dueDate->modify('+' . ($i - 1) . ' months');
            }

            self::create([
                'society_id'        => $loan['society_id'],
                'loan_id'           => $loan['id'],
                'borrower_id'       => $loan['borrower_id'],
                'installment_number' => $i,
                'due_date'          => $dueDate->format('Y-m-d'),
                'emi_amount'        => $emiAmount,
                'penalty_amount'    => 0,
                'total_due'         => $emiAmount,
                'status'            => $dueDate->format('Y-m-d') <= date('Y-m-d') ? 'due' : 'upcoming',
            ]);
            $count++;
        }

        return $count;
    }
}
