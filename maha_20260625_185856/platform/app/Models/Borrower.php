<?php
namespace App\Models;
use App\Core\Model;

class Borrower extends Model
{
    protected static string $table = 'borrowers';

    public static function search(int $societyId, string $term, int $limit = 50): array
    {
        return self::query(
            "SELECT * FROM borrowers WHERE society_id = :sid AND (full_name LIKE :term OR mobile_number LIKE :term OR customer_reference_no LIKE :term) ORDER BY full_name ASC LIMIT :lim",
            [':sid' => $societyId, ':term' => "%{$term}%", ':lim' => $limit]
        );
    }

    public static function findByMobile(int $societyId, string $mobile): ?array
    {
        return self::queryOne(
            "SELECT * FROM borrowers WHERE society_id = :sid AND mobile_number = :mobile LIMIT 1",
            [':sid' => $societyId, ':mobile' => $mobile]
        );
    }

    public static function getWithLoanCount(int $societyId, int $limit = 50, int $offset = 0): array
    {
        return self::query(
            "SELECT b.*, COUNT(l.id) as loan_count FROM borrowers b LEFT JOIN loans l ON l.borrower_id = b.id AND l.status = 'active' WHERE b.society_id = :sid GROUP BY b.id ORDER BY b.created_at DESC LIMIT {$limit} OFFSET {$offset}",
            [':sid' => $societyId]
        );
    }
}
