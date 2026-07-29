<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Logger;
use App\Models\PaymentTransaction;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Mandate;
use App\Models\EmiSchedule;

class ReportController extends Controller
{
    public function __construct()
    {
        $this->requireAuth();
    }

    /**
     * Daily collection report
     */
    public function daily(): void
    {
        $societyId = $this->getSocietyId();
        $date = $this->query('date', date('Y-m-d'));

        $db = \App\Core\App::db();
        $stmt = $db->prepare("
            SELECT pt.*, b.full_name as borrower_name, l.loan_account_number, e.installment_number 
            FROM payment_transactions pt
            JOIN borrowers b ON pt.borrower_id = b.id
            JOIN loans l ON pt.loan_id = l.id
            JOIN emi_schedules e ON pt.emi_schedule_id = e.id
            WHERE pt.society_id = ? AND DATE(pt.created_at) = ?
            ORDER BY pt.id DESC
        ");
        $stmt->execute([$societyId, $date]);
        $transactions = $stmt->fetchAll();

        // Summary metrics
        $stmtSummary = $db->prepare("
            SELECT 
                COUNT(*) as total_count,
                COALESCE(SUM(amount), 0) as total_amount,
                SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                COALESCE(SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END), 0) as success_amount,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count,
                COALESCE(SUM(CASE WHEN status = 'failed' THEN amount ELSE 0 END), 0) as failed_amount
            FROM payment_transactions
            WHERE society_id = ? AND DATE(created_at) = ?
        ");
        $stmtSummary->execute([$societyId, $date]);
        $summary = $stmtSummary->fetch();

        $this->view('reports.daily', [
            'title' => "Daily Collection Report - {$date}",
            'transactions' => $transactions,
            'summary' => $summary,
            'selected_date' => $date
        ]);
    }

    /**
     * Monthly collection report
     */
    public function monthly(): void
    {
        $societyId = $this->getSocietyId();
        $month = $this->query('month', date('Y-m'));

        $db = \App\Core\App::db();
        // Split year and month
        $parts = explode('-', $month);
        $year = $parts[0] ?? date('Y');
        $m = $parts[1] ?? date('m');

        // Fetch daily breakdowns for the month
        $stmtBreakdown = $db->prepare("
            SELECT DATE(created_at) as date,
                   COUNT(*) as total_count,
                   COALESCE(SUM(amount), 0) as total_amount,
                   SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                   COALESCE(SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END), 0) as success_amount
            FROM payment_transactions
            WHERE society_id = ? AND YEAR(created_at) = ? AND MONTH(created_at) = ?
            GROUP BY DATE(created_at)
            ORDER BY date DESC
        ");
        $stmtBreakdown->execute([$societyId, $year, $m]);
        $breakdowns = $stmtBreakdown->fetchAll();

        // Monthly Summary
        $stmtSummary = $db->prepare("
            SELECT 
                COUNT(*) as total_count,
                COALESCE(SUM(amount), 0) as total_amount,
                SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                COALESCE(SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END), 0) as success_amount
            FROM payment_transactions
            WHERE society_id = ? AND YEAR(created_at) = ? AND MONTH(created_at) = ?
        ");
        $stmtSummary->execute([$societyId, $year, $m]);
        $summary = $stmtSummary->fetch();

        $this->view('reports.monthly', [
            'title' => "Monthly Collection Report - {$month}",
            'breakdowns' => $breakdowns,
            'summary' => $summary,
            'selected_month' => $month
        ]);
    }

    /**
     * Borrower ledger / collections report
     */
    public function borrower(): void
    {
        $societyId = $this->getSocietyId();
        $borrowerId = $this->query('borrower_id', '');

        $db = \App\Core\App::db();
        
        // Fetch borrowers list for filter dropdown
        $borrowers = Borrower::query(
            "SELECT id, full_name, mobile_number FROM borrowers WHERE society_id = :sid AND status = 'active' ORDER BY full_name ASC",
            [':sid' => $societyId]
        );

        $transactions = [];
        $selectedBorrower = null;

        if ($borrowerId !== '') {
            $selectedBorrower = Borrower::find((int)$borrowerId);
            if ($selectedBorrower && (int)$selectedBorrower['society_id'] === $societyId) {
                $stmt = $db->prepare("
                    SELECT pt.*, l.loan_account_number, e.installment_number 
                    FROM payment_transactions pt
                    JOIN loans l ON pt.loan_id = l.id
                    JOIN emi_schedules e ON pt.emi_schedule_id = e.id
                    WHERE pt.society_id = ? AND pt.borrower_id = ?
                    ORDER BY pt.id DESC
                ");
                $stmt->execute([$societyId, $borrowerId]);
                $transactions = $stmt->fetchAll();
            }
        }

        $this->view('reports.borrower', [
            'title' => 'Borrower Ledger Report',
            'borrowers' => $borrowers,
            'transactions' => $transactions,
            'selected_borrower_id' => $borrowerId,
            'selected_borrower' => $selectedBorrower
        ]);
    }

    /**
     * AutoPay mandates report
     */
    public function mandate(): void
    {
        $societyId = $this->getSocietyId();
        $status = $this->query('status', '');

        $db = \App\Core\App::db();
        
        $sql = "SELECT m.*, b.full_name as borrower_name, b.mobile_number, l.loan_account_number, l.principal_amount, l.emi_amount
                FROM mandates m
                JOIN borrowers b ON m.borrower_id = b.id
                JOIN loans l ON m.loan_id = l.id
                WHERE m.society_id = :sid";
        
        $params = [':sid' => $societyId];

        if ($status !== '') {
            $sql .= " AND m.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY m.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $mandates = $stmt->fetchAll();

        $this->view('reports.mandate', [
            'title' => 'AutoPay Mandates Report',
            'mandates' => $mandates,
            'selected_status' => $status
        ]);
    }

    /**
     * Overdue/defaulted EMIs report
     */
    public function overdue(): void
    {
        $societyId = $this->getSocietyId();

        $db = \App\Core\App::db();
        $stmt = $db->prepare("
            SELECT e.*, b.full_name as borrower_name, b.mobile_number, l.loan_account_number, l.outstanding_amount
            FROM emi_schedules e
            JOIN borrowers b ON e.borrower_id = b.id
            JOIN loans l ON e.loan_id = l.id
            WHERE e.society_id = ? AND e.status = 'overdue'
            ORDER BY e.overdue_days DESC, e.due_date ASC
        ");
        $stmt->execute([$societyId]);
        $overdues = $stmt->fetchAll();

        $this->view('reports.overdue', [
            'title' => 'Overdue Installments Report',
            'overdues' => $overdues
        ]);
    }

    /**
     * Settlements tracking report
     */
    public function settlement(): void
    {
        $societyId = $this->getSocietyId();
        $settlementId = trim($this->query('settlement_id', ''));

        $db = \App\Core\App::db();
        
        $sql = "SELECT pt.*, b.full_name as borrower_name, l.loan_account_number 
                FROM payment_transactions pt
                JOIN borrowers b ON pt.borrower_id = b.id
                JOIN loans l ON pt.loan_id = l.id
                WHERE pt.society_id = :sid AND pt.status = 'success'";
        
        $params = [':sid' => $societyId];

        if ($settlementId !== '') {
            $sql .= " AND pt.settlement_id = :settlement_id";
            $params[':settlement_id'] = $settlementId;
        } else {
            $sql .= " AND pt.settlement_id IS NOT NULL";
        }

        $sql .= " ORDER BY pt.completed_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $transactions = $stmt->fetchAll();

        // Fetch distinct settlement IDs for dropdown
        $stmtList = $db->prepare("SELECT DISTINCT settlement_id FROM payment_transactions WHERE society_id = ? AND status = 'success' AND settlement_id IS NOT NULL ORDER BY completed_at DESC");
        $stmtList->execute([$societyId]);
        $settlementIds = $stmtList->fetchAll(\PDO::FETCH_COLUMN);

        $this->view('reports.settlement', [
            'title' => 'PhonePe Settlements Report',
            'transactions' => $transactions,
            'settlement_ids' => $settlementIds,
            'selected_settlement_id' => $settlementId
        ]);
    }

    /**
     * Export report data as CSV file download
     */
    public function export(string $type): void
    {
        $societyId = $this->getSocietyId();
        $db = \App\Core\App::db();

        $filename = "mahacred_{$type}_" . date('Ymd_His') . ".csv";

        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        // Add UTF-8 BOM for Excel Excel compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        switch ($type) {
            case 'daily':
                $date = $this->query('date', date('Y-m-d'));
                fputcsv($output, ['Mahacred Daily Collection Report - Date: ' . $date]);
                fputcsv($output, []);
                fputcsv($output, ['Merchant Transaction ID', 'Borrower Name', 'Loan Account', 'EMI Inst #', 'Amount (INR)', 'Status', 'PhonePe Txn ID', 'Processed At']);
                
                $stmt = $db->prepare("
                    SELECT pt.merchant_transaction_id, b.full_name, l.loan_account_number, e.installment_number, pt.amount, pt.status, pt.phonepe_transaction_id, pt.completed_at
                    FROM payment_transactions pt
                    JOIN borrowers b ON pt.borrower_id = b.id
                    JOIN loans l ON pt.loan_id = l.id
                    JOIN emi_schedules e ON pt.emi_schedule_id = e.id
                    WHERE pt.society_id = ? AND DATE(pt.created_at) = ?
                    ORDER BY pt.id DESC
                ");
                $stmt->execute([$societyId, $date]);
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    fputcsv($output, $row);
                }
                break;

            case 'monthly':
                $month = $this->query('month', date('Y-m'));
                $parts = explode('-', $month);
                $year = $parts[0] ?? date('Y');
                $m = $parts[1] ?? date('m');

                fputcsv($output, ['Mahacred Monthly Collection Report - Month: ' . $month]);
                fputcsv($output, []);
                fputcsv($output, ['Date', 'Total Transactions Raised', 'Total Value (INR)', 'Success Count', 'Collected Value (INR)']);
                
                $stmt = $db->prepare("
                    SELECT DATE(created_at) as date,
                           COUNT(*) as total_count,
                           SUM(amount) as total_amount,
                           SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                           SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as success_amount
                    FROM payment_transactions
                    WHERE society_id = ? AND YEAR(created_at) = ? AND MONTH(created_at) = ?
                    GROUP BY DATE(created_at)
                    ORDER BY date DESC
                ");
                $stmt->execute([$societyId, $year, $m]);
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    fputcsv($output, $row);
                }
                break;

            case 'overdue':
                fputcsv($output, ['Mahacred Overdue Installments Report - Generated: ' . date('Y-m-d')]);
                fputcsv($output, []);
                fputcsv($output, ['Borrower Name', 'Mobile Number', 'Loan Account', 'EMI Inst #', 'Due Date', 'EMI Amount (INR)', 'Penalty (INR)', 'Total Due (INR)', 'Overdue Days']);
                
                $stmt = $db->prepare("
                    SELECT b.full_name, b.mobile_number, l.loan_account_number, e.installment_number, e.due_date, e.emi_amount, e.penalty_amount, e.total_due, e.overdue_days
                    FROM emi_schedules e
                    JOIN borrowers b ON e.borrower_id = b.id
                    JOIN loans l ON e.loan_id = l.id
                    WHERE e.society_id = ? AND e.status = 'overdue'
                    ORDER BY e.overdue_days DESC, e.due_date ASC
                ");
                $stmt->execute([$societyId]);
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    fputcsv($output, $row);
                }
                break;

            case 'mandates':
                fputcsv($output, ['Mahacred AutoPay Mandates Report - Generated: ' . date('Y-m-d')]);
                fputcsv($output, []);
                fputcsv($output, ['Merchant Sub ID', 'PhonePe Sub ID', 'Borrower Name', 'Mobile', 'Loan Account', 'Max Debit Limit (INR)', 'Frequency', 'Expiry Date', 'Status']);
                
                $stmt = $db->prepare("
                    SELECT m.merchant_subscription_id, m.phonepe_subscription_id, b.full_name, b.mobile_number, l.loan_account_number, m.max_amount, m.frequency, m.valid_upto, m.status
                    FROM mandates m
                    JOIN borrowers b ON m.borrower_id = b.id
                    JOIN loans l ON m.loan_id = l.id
                    WHERE m.society_id = ?
                    ORDER BY m.id DESC
                ");
                $stmt->execute([$societyId]);
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    fputcsv($output, $row);
                }
                break;

            default:
                fputcsv($output, ['Invalid report type requested.']);
        }

        fclose($output);
        exit;
    }
}
