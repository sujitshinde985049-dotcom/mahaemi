<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\AuditLog;
use App\Models\WebhookLog;
use App\Models\ApiLog;

class AuditController extends Controller
{
    public function __construct()
    {
        $this->requireSuperAdmin();
    }

    /**
     * View system audit log records
     */
    public function audit(): void
    {
        $search = trim($this->query('search', ''));
        $db = \App\Core\App::db();

        $sql = "SELECT a.*, ad.full_name as admin_name, s.name as society_name 
                FROM audit_logs a
                LEFT JOIN admins ad ON a.admin_id = ad.id
                LEFT JOIN societies s ON a.society_id = s.id";
        
        $params = [];

        if ($search !== '') {
            $sql .= " WHERE a.action LIKE :search OR a.entity_type LIKE :search2 OR ad.full_name LIKE :search3 OR s.name LIKE :search4";
            $params[':search'] = "%{$search}%";
            $params[':search2'] = "%{$search}%";
            $params[':search3'] = "%{$search}%";
            $params[':search4'] = "%{$search}%";
        }

        $sql .= " ORDER BY a.id DESC LIMIT 500";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();

        $this->view('logs.audit', [
            'title' => 'System Audit Logs - Mahacred',
            'logs' => $logs,
            'search' => $search
        ]);
    }

    /**
     * View received webhook callbacks from PhonePe
     */
    public function webhook(): void
    {
        $status = trim($this->query('status', ''));
        $db = \App\Core\App::db();

        $sql = "SELECT w.*, s.name as society_name 
                FROM webhook_logs w
                LEFT JOIN societies s ON w.society_id = s.id";
        
        $params = [];

        if ($status !== '') {
            $sql .= " WHERE w.processing_status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY w.id DESC LIMIT 500";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();

        $this->view('logs.webhook', [
            'title' => 'PhonePe Webhook Logs - Mahacred',
            'logs' => $logs,
            'selected_status' => $status
        ]);
    }

    /**
     * View outgoing API logs made to PhonePe
     */
    public function api(): void
    {
        $service = trim($this->query('service', ''));
        $db = \App\Core\App::db();

        $sql = "SELECT a.*, s.name as society_name 
                FROM api_logs a
                LEFT JOIN societies s ON a.society_id = s.id";
        
        $params = [];

        if ($service !== '') {
            $sql .= " WHERE a.service = :service";
            $params[':service'] = $service;
        }

        $sql .= " ORDER BY a.id DESC LIMIT 500";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();

        $this->view('logs.api', [
            'title' => 'Outgoing API Logs - Mahacred',
            'logs' => $logs,
            'selected_service' => $service
        ]);
    }
}
