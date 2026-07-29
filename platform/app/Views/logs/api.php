<!-- Outgoing API Connection Logs (Super Admin) -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">Outgoing API Request Logs (PhonePe Endpoints)</div>

    <!-- Filter Form -->
    <form action="<?php echo url('logs/api'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0; max-width: 200px;">
            <label class="form-label" for="service">Service Category</label>
            <select id="service" name="service" class="form-control">
                <option value="">-- All --</option>
                <option value="phonepe" <?php echo $selected_service === 'phonepe' ? 'selected' : ''; ?>>PhonePe Core APIs</option>
                <option value="phonepe_oauth" <?php echo $selected_service === 'phonepe_oauth' ? 'selected' : ''; ?>>PhonePe OAuth Tokens</option>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Query</button>
        <?php if ($selected_service !== ''): ?>
            <a href="<?php echo url('logs/api'); ?>" class="btn btn-secondary" style="background: none; border-color: transparent;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table" style="font-size: 13px;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cooperative/NBFC</th>
                    <th>Method</th>
                    <th>Endpoint Route</th>
                    <th>HTTP Code</th>
                    <th>Duration (ms)</th>
                    <th>Status</th>
                    <th>Network errors</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="9" class="text-muted" style="text-align: center; padding: 40px 0;">No outgoing API calls recorded.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><code>#<?php echo $log['id']; ?></code></td>
                            <td><?php echo htmlspecialchars($log['society_name'] ?: 'Global / OAuth'); ?></td>
                            <td><strong style="color: var(--primary);"><?php echo htmlspecialchars($log['method']); ?></strong></td>
                            <td style="max-width: 300px; overflow-x: auto; white-space: nowrap; font-family: monospace;">
                                <?php echo htmlspecialchars($log['endpoint']); ?>
                            </td>
                            <td><strong><code><?php echo $log['response_code']; ?></code></strong></td>
                            <td><code><?php echo $log['duration_ms']; ?> ms</code></td>
                            <td>
                                <span class="badge badge-<?php echo $log['is_success'] === 1 ? 'success' : 'danger'; ?>">
                                    <?php echo $log['is_success'] === 1 ? 'SUCCESS' : 'FAILED'; ?>
                                </span>
                            </td>
                            <td style="color: var(--danger); font-size: 12px; max-width: 180px; word-break: break-all;">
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
