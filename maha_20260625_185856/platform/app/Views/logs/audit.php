<!-- System Audit Logs -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">System Audit Log Trail</div>

    <!-- Search/Filter -->
    <form action="<?php echo url('logs/audit'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px;">
        <input type="text" name="search" class="form-control" placeholder="Search logs by action, admin, or institution..." value="<?php echo htmlspecialchars($search); ?>" style="max-width: 400px;">
        <button type="submit" class="btn btn-secondary">Search</button>
        <?php if ($search !== ''): ?>
            <a href="<?php echo url('logs/audit'); ?>" class="btn btn-secondary" style="background: none; border-color: transparent;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table" style="font-size: 13px;">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Cooperative/NBFC</th>
                    <th>User Admin</th>
                    <th>Action</th>
                    <th>Entity Type</th>
                    <th>ID</th>
                    <th>State changes</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="8" class="text-muted" style="text-align: center; padding: 40px 0;">No audit records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="text-muted"><?php echo date('d M Y, H:i:s', strtotime($log['created_at'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($log['society_name'] ?: 'Global / Mahacred'); ?></strong></td>
                            <td><strong><?php echo htmlspecialchars($log['admin_name'] ?? 'System / Cron'); ?></strong></td>
                            <td><code><?php echo htmlspecialchars($log['action']); ?></code></td>
                            <td><?php echo htmlspecialchars($log['entity_type'] ?: '-'); ?></td>
                            <td><code>#<?php echo $log['entity_id'] ?: '-'; ?></code></td>
                            <td style="max-width: 250px; overflow-x: auto; white-space: nowrap;">
                                <?php if ($log['new_values']): ?>
                                    <span style="font-size: 11px; font-family: monospace; color: var(--text-secondary);">
                                        <?php echo htmlspecialchars(substr($log['new_values'], 0, 80)); ?><?php echo strlen($log['new_values']) > 80 ? '...' : ''; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><code><?php echo htmlspecialchars($log['ip_address'] ?: '-'); ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
