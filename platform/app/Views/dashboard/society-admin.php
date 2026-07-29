<!-- Society Admin Dashboard -->

<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Active Borrowers</div>
            <div class="kpi-value"><?php echo $stats['total_borrowers']; ?></div>
        </div>
        <div class="kpi-icon"><i data-lucide="users"></i></div>
    </div>
    
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Active Loans</div>
            <div class="kpi-value"><?php echo $stats['active_loans']; ?></div>
        </div>
        <div class="kpi-icon"><i data-lucide="credit-card"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Active Mandates</div>
            <div class="kpi-value" style="color: var(--success);"><?php echo $stats['active_mandates']; ?> <span style="font-size: 13px; color: var(--text-muted); font-weight: normal;">/ <?php echo $stats['active_mandates'] + $stats['pending_mandates']; ?></span></div>
        </div>
        <div class="kpi-icon" style="color: var(--success);"><i data-lucide="key-round"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">30-Day Collections</div>
            <div class="kpi-value">₹<?php echo number_format($stats['collection_30_days'], 2); ?></div>
        </div>
        <div class="kpi-icon"><i data-lucide="wallet"></i></div>
    </div>
</div>

<!-- Today's Execution Summary Card -->
<div class="card" style="border-left: 4px solid var(--primary);">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Today's Collection Running Statistics (<?php echo date('d M Y'); ?>)</span>
        <a href="<?php echo url('collections/today'); ?>" class="btn btn-secondary btn-sm">Process Today's Queue</a>
    </div>
    
    <div class="kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); margin-bottom: 0; gap: 12px;">
        <div style="background-color: var(--bg-main); padding: 10px 14px; border-radius: var(--radius-sm); border: 1px solid var(--border-glow);">
            <div class="kpi-label">Due EMIs Today</div>
            <div style="font-size: 18px; font-weight: 700; margin-top: 2px; color: var(--text-primary);"><?php echo $stats['today_due_count']; ?></div>
            <div style="font-size: 11px; color: var(--text-muted); margin-top: 1px;">Value: ₹<?php echo number_format($stats['today_due_amt'], 2); ?></div>
        </div>
        
        <div style="background-color: rgba(16, 185, 129, 0.05); padding: 10px 14px; border-radius: var(--radius-sm); border: 1px solid rgba(16, 185, 129, 0.15);">
            <div class="kpi-label" style="color: var(--success);">Debited / Paid</div>
            <div style="font-size: 18px; font-weight: 700; margin-top: 2px; color: var(--success);"><?php echo $stats['today_paid_count']; ?></div>
            <div style="font-size: 11px; color: var(--success); margin-top: 1px; opacity: 0.85;">Value: ₹<?php echo number_format($stats['today_paid_amt'], 2); ?></div>
        </div>

        <div style="background-color: rgba(239, 68, 68, 0.05); padding: 10px 14px; border-radius: var(--radius-sm); border: 1px solid rgba(239, 68, 68, 0.15);">
            <div class="kpi-label" style="color: var(--danger);">Failed Collections</div>
            <div style="font-size: 18px; font-weight: 700; margin-top: 2px; color: var(--danger);"><?php echo $stats['today_failed_count']; ?></div>
            <div style="font-size: 11px; color: var(--danger); margin-top: 1px; opacity: 0.85;">Value: ₹<?php echo number_format($stats['today_due_amt'] - $stats['today_paid_amt'], 2); ?></div>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Chart Card -->
    <div class="card">
        <div class="card-title">Collection Analytics (Last 7 Days)</div>
        <div style="height: 200px; position: relative;">
            <canvas id="collectionChart" height="200" style="width: 100%;"></canvas>
        </div>
    </div>

    <!-- Notifications & Activity Card -->
    <div class="card">
        <div class="card-title">Recent System Alerts</div>
        <div class="notification-list" style="display: flex; flex-direction: column; gap: 8px; max-height: 200px; overflow-y: auto;">
            <?php if (empty($notifications)): ?>
                <div class="text-muted" style="text-align: center; padding: 30px 0; font-size: 13px;">No active system alerts.</div>
            <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                    <div style="padding: 8px 12px; border-radius: var(--radius-sm); background-color: var(--bg-main); border-left: 3px solid var(--<?php echo $notif['type'] === 'error' ? 'danger' : ($notif['type'] === 'success' ? 'success' : 'info'); ?>); border-top: 1px solid var(--border-glow); border-bottom: 1px solid var(--border-glow); border-right: 1px solid var(--border-glow);">
                        <div class="flex-between">
                            <strong style="font-size: 12.5px; color: var(--text-primary);"><?php echo htmlspecialchars($notif['title']); ?></strong>
                            <span style="font-size: 10px; color: var(--text-muted);"><?php echo date('d M H:i', strtotime($notif['created_at'])); ?></span>
                        </div>
                        <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">
                            <?php echo htmlspecialchars($notif['message']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Collections Table -->
<div class="card">
    <div class="card-title">Recent Transactions</div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Merchant Tx ID</th>
                    <th>Borrower Name</th>
                    <th>Loan Account</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_transactions)): ?>
                    <tr>
                        <td colspan="6" class="text-muted" style="text-align: center;">No transactions made yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recent_transactions as $txn): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($txn['merchant_transaction_id']); ?></code></td>
                            <td><strong><?php echo htmlspecialchars($txn['borrower_name']); ?></strong></td>
                            <td><code><?php echo htmlspecialchars($txn['loan_account_number']); ?></code></td>
                            <td>₹<?php echo number_format($txn['amount'], 2); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $txn['status'] === 'success' ? 'success' : ($txn['status'] === 'failed' ? 'danger' : 'warning'); ?>">
                                    <?php echo $txn['status']; ?>
                                </span>
                            </td>
                            <td class="text-muted"><?php echo date('d M Y, H:i', strtotime($txn['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Load Chart.js from CDN dynamically inside the page -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('collectionChart').getContext('2d');
    
    // Prepare PHP data
    const dates = <?php echo json_encode(array_column($chart_data, 'date')); ?>;
    const amounts = <?php echo json_encode(array_column($chart_data, 'amount')); ?>;
    
    // Format dates to readable formats
    const formattedLabels = dates.map(d => {
        const dateObj = new Date(d);
        return dateObj.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
    });

    const primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#005BDB';

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: formattedLabels.length ? formattedLabels : ['No Data'],
            datasets: [{
                label: 'Collection (₹)',
                data: amounts.length ? amounts : [0],
                borderColor: primaryColor,
                backgroundColor: 'rgba(124, 58, 237, 0.05)',
                borderWidth: 3,
                pointBackgroundColor: primaryColor,
                pointHoverRadius: 6,
                fill: true,
                tension: 0.35
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(124, 58, 237, 0.06)' },
                    ticks: { color: '#9CA3AF', font: { family: 'Inter' } }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#9CA3AF', font: { family: 'Inter' } }
                }
            }
        }
    });
});
</script>
