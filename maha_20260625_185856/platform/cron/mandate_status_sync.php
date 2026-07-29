<?php
/**
 * Mandate Status Sync Cron
 * Run hourly:
 * Find all CREATED or PENDING mandates in the last 7 days and sync status from PhonePe.
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');

require_once APP_PATH . '/Core/App.php';

$app = new \App\Core\App();
$app->boot();

use App\Models\Mandate;
use App\Models\MandateEvent;
use App\Models\Society;
use App\Services\PhonePe\PhonePeConfig;
use App\Services\PhonePe\PhonePeTokenManager;
use App\Services\PhonePe\PhonePeClient;
use App\Services\PhonePe\SubscriptionService;
use App\Services\PhonePe\ResponseMapper;
use App\Core\Logger;

Logger::log('info', "mandate_status_sync.php started.");

$config = new PhonePeConfig();
$tokenManager = new PhonePeTokenManager($config);
$client = new PhonePeClient($config, $tokenManager);
$subscriptionService = new SubscriptionService($client, $config);

// Get mandates pending/created in last 7 days
$stmt = \App\Core\App::db()->prepare("
    SELECT * FROM mandates 
    WHERE status IN ('CREATED', 'PENDING') 
      AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$stmt->execute();
$mandates = $stmt->fetchAll();

Logger::log('info', "Found " . count($mandates) . " pending mandates to check.");

foreach ($mandates as $mandate) {
    $societyId = (int)$mandate['society_id'];
    $society = Society::findById($societyId);
    $societyMerchantId = $society['phonepe_merchant_id'] ?? null;
    $id = (int)$mandate['id'];

    try {
        $result = $subscriptionService->getStatus($mandate['merchant_subscription_id'], $societyMerchantId, $societyId);

        if (!$result['success']) {
            Logger::log('error', "Failed to sync status for Mandate ID: {$id}. Error: {$result['message']}");
            continue;
        }

        $newStatus = ResponseMapper::mapSubscriptionStatus($result['status']);
        $oldStatus = $mandate['status'];

        $updateData = [
            'status' => $newStatus,
            'status_last_checked' => date('Y-m-d H:i:s'),
            'failure_reason' => $result['failure_reason']
        ];

        if ($result['phonepe_subscription_id']) {
            $updateData['phonepe_subscription_id'] = $result['phonepe_subscription_id'];
        }

        Mandate::update($id, $updateData);

        if ($oldStatus !== $newStatus) {
            MandateEvent::create([
                'mandate_id' => $id,
                'event_type' => 'SYNC_STATUS_CHANGED',
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'event_data' => json_encode($result['raw_data']),
                'source' => 'status_poll'
            ]);

            Logger::log('info', "Mandate ID {$id} status updated via sync from {$oldStatus} to {$newStatus}", ['society_id' => $societyId]);
        }
    } catch (\Exception $e) {
        Logger::log('error', "Exception during sync of Mandate ID: {$id}. Message: " . $e->getMessage());
    }
}

// Auto-expire mandates older than 7 days that are still CREATED/PENDING
$expireStmt = \App\Core\App::db()->prepare("
    UPDATE mandates 
    SET status = 'EXPIRED', status_last_checked = NOW()
    WHERE status IN ('CREATED', 'PENDING') 
      AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$expireStmt->execute();
$expiredCount = $expireStmt->rowCount();
if ($expiredCount > 0) {
    Logger::log('info', "Auto-expired {$expiredCount} mandates older than 7 days.");
}

Logger::log('info', "mandate_status_sync.php finished.");
