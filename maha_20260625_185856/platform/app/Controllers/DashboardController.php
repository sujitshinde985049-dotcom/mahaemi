<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Society;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Mandate;
use App\Models\EmiSchedule;
use App\Models\PaymentTransaction;
use App\Models\Notification;
use App\Models\AuditLog;

class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $user = Auth::user();

        if ($user['role'] === 'super_admin') {
            $this->superAdminDashboard();
        } else {
            $this->societyAdminDashboard($user['society_id']);
        }
    }

    private function superAdminDashboard(): void
    {
        // 1. Society Stats
        $db = \App\Core\App::db();
        
        $societiesCount = $db->query("SELECT COUNT(*) as total, 
                                     SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                                     SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended
                              FROM societies")->fetch();

        // 2. Transaction Stats (System Wide, Last 30 Days)
        $txStats = $db->query("SELECT COUNT(*) as total_tx,
                                     COALESCE(SUM(amount), 0) as total_volume,
                                     SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_tx,
                                     COALESCE(SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END), 0) as success_volume
                              FROM payment_transactions 
                              WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch();

        // 3. Recent societies
        $recentSocieties = Society::query("SELECT * FROM societies ORDER BY id DESC LIMIT 5");

        // 4. Recent system-wide audit logs
        $recentAudits = AuditLog::query("
            SELECT a.*, ad.full_name as admin_name 
            FROM audit_logs a
            LEFT JOIN admins ad ON a.admin_id = ad.id
            ORDER BY a.created_at DESC LIMIT 5
        ");

        $this->view('dashboard.super-admin', [
            'title' => 'Super Admin Dashboard',
            'stats' => [
                'total_societies' => $societiesCount['total'] ?? 0,
                'active_societies' => $societiesCount['active'] ?? 0,
                'suspended_societies' => $societiesCount['suspended'] ?? 0,
                'total_tx' => $txStats['total_tx'] ?? 0,
                'total_volume' => $txStats['total_volume'] ?? 0,
                'success_tx' => $txStats['success_tx'] ?? 0,
                'success_volume' => $txStats['success_volume'] ?? 0,
            ],
            'recent_societies' => $recentSocieties,
            'recent_audits' => $recentAudits,
        ], 'app');
    }

    private function societyAdminDashboard(int $societyId): void
    {
        $db = \App\Core\App::db();
        $today = date('Y-m-d');

        // 1. Borrower Count
        $stmt = $db->prepare("SELECT COUNT(*) FROM borrowers WHERE society_id = ? AND status = 'active'");
        $stmt->execute([$societyId]);
        $totalBorrowers = $stmt->fetchColumn();

        // 2. Active Loans
        $stmt = $db->prepare("SELECT COUNT(*), COALESCE(SUM(outstanding_amount), 0) FROM loans WHERE society_id = ? AND status = 'active'");
        $stmt->execute([$societyId]);
        $loanData = $stmt->fetch();
        $activeLoansCount = $loanData['COUNT(*)'] ?? 0;
        $totalOutstanding = $loanData['COALESCE(SUM(outstanding_amount), 0)'] ?? 0;

        // 3. Mandate Stats
        $stmt = $db->prepare("SELECT 
                                SUM(CASE WHEN status = 'ACTIVE' THEN 1 ELSE 0 END) as active,
                                SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) as pending
                              FROM mandates WHERE society_id = ?");
        $stmt->execute([$societyId]);
        $mandateStats = $stmt->fetch();

        // 4. Today's Due EMIs
        $stmt = $db->prepare("SELECT 
                                COUNT(*) as total_due,
                                COALESCE(SUM(total_due), 0) as total_due_amt,
                                SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count,
                                COALESCE(SUM(CASE WHEN status = 'paid' THEN paid_amount ELSE 0 END), 0) as paid_amt,
                                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
                              FROM emi_schedules 
                              WHERE society_id = ? AND due_date = ?");
        $stmt->execute([$societyId, $today]);
        $todayEmiStats = $stmt->fetch();

        // 5. Total Collection in Last 30 Days
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payment_transactions 
                              WHERE society_id = ? AND status = 'success' AND completed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute([$societyId]);
        $collection30Days = $stmt->fetchColumn();

        // 6. Recent Notifications
        $notifications = Notification::getUnread($societyId, 5);

        // 7. Recent Transactions
        $stmt = $db->prepare("
            SELECT pt.*, b.full_name as borrower_name, l.loan_account_number 
            FROM payment_transactions pt
            JOIN borrowers b ON pt.borrower_id = b.id
            JOIN loans l ON pt.loan_id = l.id
            WHERE pt.society_id = ?
            ORDER BY pt.created_at DESC LIMIT 5
        ");
        $stmt->execute([$societyId]);
        $recentTransactions = $stmt->fetchAll();

        // 8. 7-Day Collection History for Chart
        $stmt = $db->prepare("
            SELECT DATE(completed_at) as date, COALESCE(SUM(amount), 0) as amount
            FROM payment_transactions
            WHERE society_id = ? AND status = 'success' AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
            GROUP BY DATE(completed_at)
            ORDER BY date ASC
        ");
        $stmt->execute([$societyId]);
        $chartData = $stmt->fetchAll();

        $this->view('dashboard.society-admin', [
            'title' => 'Dashboard',
            'stats' => [
                'total_borrowers' => $totalBorrowers,
                'active_loans' => $activeLoansCount,
                'total_outstanding' => $totalOutstanding,
                'active_mandates' => $mandateStats['active'] ?? 0,
                'pending_mandates' => $mandateStats['pending'] ?? 0,
                'today_due_count' => $todayEmiStats['total_due'] ?? 0,
                'today_due_amt' => $todayEmiStats['total_due_amt'] ?? 0,
                'today_paid_count' => $todayEmiStats['paid_count'] ?? 0,
                'today_paid_amt' => $todayEmiStats['paid_amt'] ?? 0,
                'today_failed_count' => $todayEmiStats['failed_count'] ?? 0,
                'collection_30_days' => $collection30Days,
            ],
            'notifications' => $notifications,
            'recent_transactions' => $recentTransactions,
            'chart_data' => $chartData,
        ], 'app');
    }
}
