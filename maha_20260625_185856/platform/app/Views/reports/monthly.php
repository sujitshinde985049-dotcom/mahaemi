<!-- Monthly Collection Report -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Monthly Collection Summary Report</span>
        <a href="<?php echo url('reports/export/monthly?month=' . $selected_month); ?>" class="btn btn-primary btn-sm">📥 Export as CSV</a>
    </div>

    <!-- Filter Form -->
    <form action="<?php echo url('reports/monthly'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0; max-width: 250px;">
            <label class="form-label" for="month">Select Report Month</label>
            <input type="month" id="month" name="month" class="form-control" value="<?php echo $selected_month; ?>">
        </div>
        <button type="submit" class="btn btn-secondary">Query</button>
    </form>

    <!-- Summary metrics -->
    <div class="kpi-grid" style="grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
        <div style="background-color: rgba(255,255,255,0.01); padding: 20px; border-radius: var(--radius-sm); border: 1px solid var(--border-glow);">
            <div class="kpi-label">Monthly Total Value (Debits Raised)</div>
            <div style="font-size: 24px; font-weight: 700; margin-top: 4px;">₹<?php echo number_format($summary['total_amount'] ?? 0, 2); ?></div>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">Total debits processed: <?php echo $summary['total_count'] ?? 0; ?> attempts</div>
        </div>
        
        <div style="background-color: rgba(16, 185, 129, 0.02); padding: 20px; border-radius: var(--radius-sm); border: 1px solid rgba(16, 185, 129, 0.1);">
            <div class="kpi-label" style="color: var(--success);">Monthly Realized Collection (Success)</div>
            <div style="font-size: 24px; font-weight: 700; margin-top: 4px; color: var(--success);">₹<?php echo number_format($summary['success_amount'] ?? 0, 2); ?></div>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">Successful transactions count: <?php echo $summary['success_count'] ?? 0; ?> successful</div>
        </div>
    </div>

    <!-- Monthly Breakdowns Table -->
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Transactions Raised</th>
                    <th>Expected Value (INR)</th>
                    <th>Success Count</th>
                    <th>Realized Collection (INR)</th>
                    <th>Realized Ratio (%)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($breakdowns)): ?>
                    <tr>
                        <td colspan="6" class="text-muted" style="text-align: center; padding: 40px 0;">No collections recorded during this month.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($breakdowns as $b): ?>
                        <tr>
                            <td><strong><?php echo date('d M Y (D)', strtotime($b['date'])); ?></strong></td>
                            <td><?php echo $b['total_count']; ?></td>
                            <td>₹<?php echo number_format($b['total_amount'], 2); ?></td>
                            <td style="color: var(--success); font-weight: 600;"><?php echo $b['success_count']; ?></td>
                            <td><strong>₹<?php echo number_format($b['success_amount'], 2); ?></strong></td>
                            <td>
                                <?php 
                                    $ratio = $b['total_amount'] > 0 ? ($b['success_amount'] / $b['total_amount']) * 100 : 0;
                                    $ratioColor = 'var(--text-muted)';
                                    if ($ratio >= 90) $ratioColor = 'var(--success)';
                                    elseif ($ratio < 50) $ratioColor = 'var(--danger)';
                                ?>
                                <span style="font-weight: 600; color: <?php echo $ratioColor; ?>;">
                                    <?php echo number_format($ratio, 1); ?>%
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
