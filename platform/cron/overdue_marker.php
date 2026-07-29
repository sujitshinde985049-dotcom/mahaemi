<?php
/**
 * Overdue Marker Cron
 * Run daily at 11:00 PM IST:
 * 1. Find all unpaid EMI schedules where due_date < TODAY.
 * 2. Mark them as 'overdue' and calculate overdue_days.
 * 3. Update parent loan overdue installment counts.
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');

require_once APP_PATH . '/Core/App.php';

$app = new \App\Core\App();
$app->boot();

use App\Core\Logger;

Logger::log('info', "overdue_marker.php started.");

$db = \App\Core\App::db();
$today = date('Y-m-d');

// 1. Mark EMIs overdue and update overdue days
$stmt = $db->prepare("
    UPDATE emi_schedules 
    SET status = 'overdue',
        overdue_days = DATEDIFF(?, due_date)
    WHERE due_date < ? 
      AND status IN ('upcoming', 'due', 'notified', 'collection_initiated', 'failed')
");
$stmt->execute([$today, $today]);
$affectedEmis = $stmt->rowCount();

// 2. Refresh overdue days for already overdue EMIs
$stmtRefresh = $db->prepare("
    UPDATE emi_schedules 
    SET overdue_days = DATEDIFF(?, due_date)
    WHERE status = 'overdue'
");
$stmtRefresh->execute([$today]);

Logger::log('info', "Marked {$affectedEmis} EMIs as overdue and refreshed overdue days.");

// 3. Update overdue_installments count on loans
$stmtLoans = $db->prepare("
    UPDATE loans l
    SET l.overdue_installments = (
        SELECT COUNT(*) 
        FROM emi_schedules e 
        WHERE e.loan_id = l.id 
          AND e.status = 'overdue'
    ),
    l.pending_installments = (
        SELECT COUNT(*) 
        FROM emi_schedules e 
        WHERE e.loan_id = l.id 
          AND e.status NOT IN ('paid', 'waived', 'cancelled')
    )
    WHERE l.status = 'active'
");
$stmtLoans->execute();
$affectedLoans = $stmtLoans->rowCount();

Logger::log('info', "Updated overdue counts on {$affectedLoans} active loans.");

Logger::log('info', "overdue_marker.php finished.");
