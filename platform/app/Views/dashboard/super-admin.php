<!-- Super Admin Dashboard -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Total Institutions</div>
            <div class="kpi-value"><?php echo $stats['total_societies']; ?></div>
        </div>
        <div class="kpi-icon"><i data-lucide="building-2"></i></div>
    </div>
    
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Active Institutions</div>
            <div class="kpi-value" style="color: var(--success);"><?php echo $stats['active_societies']; ?></div>
        </div>
        <div class="kpi-icon" style="color: var(--success);"><i data-lucide="check-circle-2"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Suspended MIDs</div>
            <div class="kpi-value" style="color: var(--danger);"><?php echo $stats['suspended_societies']; ?></div>
        </div>
        <div class="kpi-icon" style="color: var(--danger);"><i data-lucide="x-circle"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">30-Day Tx Vol</div>
            <div class="kpi-value">₹<?php echo number_format($stats['success_volume'] / 1, 2); ?></div>
        </div>
        <div class="kpi-icon"><i data-lucide="trending-up"></i></div>
    </div>
</div>

<div class="grid-2">
    <!-- Recent Societies -->
    <div class="card">
        <div class="card-glow"></div>
        <div class="card-title">
            <span>Recent Cooperative Institutions</span>
            <a href="<?php echo url('societies/create'); ?>" class="btn btn-primary btn-sm">+ Add New</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Institution Name</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_societies)): ?>
                        <tr>
                            <td colspan="4" class="text-muted" style="text-align: center;">No societies registered yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_societies as $soc): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($soc['code']); ?></code></td>
                                <td><strong><?php echo htmlspecialchars($soc['name']); ?></strong></td>
                                <td>
                                    <span class="badge badge-<?php echo $soc['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo $soc['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?php echo url('societies/' . $soc['id']); ?>" class="btn btn-secondary btn-sm">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Audit Logs -->
    <div class="card">
        <div class="card-title">
            <span>Recent System Activity</span>
            <a href="<?php echo url('logs/audit'); ?>" style="font-size: 13px; color: var(--primary); text-decoration: none;">View All →</a>
        </div>
        <div class="table-responsive">
            <table class="table" style="font-size: 13px;">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Action</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_audits)): ?>
                        <tr>
                            <td colspan="3" class="text-muted" style="text-align: center;">No activity logged yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_audits as $audit): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($audit['admin_name'] ?? 'System'); ?></td>
                                <td><code><?php echo htmlspecialchars($audit['action']); ?></code></td>
                                <td class="text-muted"><?php echo date('d M H:i', strtotime($audit['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
