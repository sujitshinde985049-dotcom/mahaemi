<!-- Webhook Logs (Super Admin) -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">Received Webhook Callback Logs (PhonePe AutoPay)</div>

    <!-- Filter Form -->
    <form action="<?php echo url('logs/webhook'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0; max-width: 200px;">
            <label class="form-label" for="status">Processing Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">-- All Status --</option>
                <option value="processed" <?php echo $selected_status === 'processed' ? 'selected' : ''; ?>>Processed</option>
                <option value="failed" <?php echo $selected_status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                <option value="duplicate" <?php echo $selected_status === 'duplicate' ? 'selected' : ''; ?>>Duplicate</option>
                <option value="received" <?php echo $selected_status === 'received' ? 'selected' : ''; ?>>Received</option>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Query</button>
        <?php if ($selected_status !== ''): ?>
            <a href="<?php echo url('logs/webhook'); ?>" class="btn btn-secondary" style="background: none; border-color: transparent;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table" style="font-size: 13px;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Event Type</th>
                    <th>Signature Authenticated</th>
                    <th>Cooperative/NBFC</th>
                    <th>IP Address</th>
                    <th>Processing status</th>
                    <th>Errors</th>
                    <th>Received At</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="8" class="text-muted" style="text-align: center; padding: 40px 0;">No webhooks logs recorded.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><code>#<?php echo $log['id']; ?></code></td>
                            <td><strong><code><?php echo htmlspecialchars($log['event_type'] ?: 'UNKNOWN'); ?></code></strong></td>
                            <td>
                                <?php if ($log['signature_valid'] === 1): ?>
                                    <span style="color: var(--success); font-weight: bold;">✓ VALID</span>
                                <?php else: ?>
                                    <span style="color: var(--danger); font-weight: bold;">✗ INVALID / UNAUTHORIZED</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($log['society_name'] ?: '-'); ?></td>
                            <td><code><?php echo htmlspecialchars($log['ip_address'] ?: '-'); ?></code></td>
                            <td>
                                <?php 
                                    $badgeClass = 'secondary';
                                    if ($log['processing_status'] === 'processed') $badgeClass = 'success';
                                    elseif ($log['processing_status'] === 'failed') $badgeClass = 'danger';
                                    elseif ($log['processing_status'] === 'duplicate') $badgeClass = 'warning';
                                    elseif ($log['processing_status'] === 'received') $badgeClass = 'info';
                                ?>
                                <span class="badge badge-<?php echo $badgeClass; ?>">
                                    <?php echo $log['processing_status']; ?>
                                </span>
                            </td>
                            <td style="color: var(--danger); font-size: 12px; max-width: 200px; word-break: break-all;">
                                <?php echo htmlspecialchars($log['error_message'] ?: '-'); ?>
                            </td>
                            <td class="text-muted"><?php echo date('d M Y, H:i:s', strtotime($log['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
