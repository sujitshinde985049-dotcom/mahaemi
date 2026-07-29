<!-- Daily Collection Report -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Daily Collection Summary Report</span>
        <a href="<?php echo url('reports/export/daily?date=' . $selected_date); ?>" class="btn btn-primary btn-sm">📥 Export as CSV</a>
    </div>

    <!-- Filter Form -->
    <form action="<?php echo url('reports/daily'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0; max-width: 250px;">
            <label class="form-label" for="date">Select Report Date</label>
            <input type="date" id="date" name="date" class="form-control" value="<?php echo $selected_date; ?>">
        </div>
        <button type="submit" class="btn btn-secondary">Query</button>
    </form>

    <!-- Metrics Cards -->
    <div class="kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); margin-bottom: 24px;">
        <div style="background-color: rgba(255,255,255,0.01); padding: 16px; border-radius: var(--radius-sm); border: 1px solid var(--border-glow);">
            <div class="kpi-label">Total Debits Raised</div>
            <div style="font-size: 22px; font-weight: 700; margin-top: 4px;"><?php echo $summary['total_count'] ?? 0; ?></div>
            <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Value: ₹<?php echo number_format($summary['total_amount'] ?? 0, 2); ?></div>
        </div>
        <div style="background-color: rgba(16, 185, 129, 0.02); padding: 16px; border-radius: var(--radius-sm); border: 1px solid rgba(16, 185, 129, 0.1);">
            <div class="kpi-label" style="color: var(--success);">Successful collections</div>
            <div style="font-size: 22px; font-weight: 700; margin-top: 4px; color: var(--success);"><?php echo $summary['success_count'] ?? 0; ?></div>
            <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Value: ₹<?php echo number_format($summary['success_amount'] ?? 0, 2); ?></div>
        </div>
        <div style="background-color: rgba(239, 68, 68, 0.02); padding: 16px; border-radius: var(--radius-sm); border: 1px solid rgba(239, 68, 68, 0.1);">
            <div class="kpi-label" style="color: var(--danger);">Declined / Failed</div>
            <div style="font-size: 22px; font-weight: 700; margin-top: 4px; color: var(--danger);"><?php echo $summary['failed_count'] ?? 0; ?></div>
            <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Value: ₹<?php echo number_format($summary['failed_amount'] ?? 0, 2); ?></div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Merchant Tx ID</th>
                    <th>Borrower Name</th>
                    <th>Loan Account</th>
                    <th>Inst #</th>
                    <th>Amount</th>
                    <th>PhonePe Tx ID</th>
                    <th>Status</th>
                    <th>Processed At</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="8" class="text-muted" style="text-align: center; padding: 40px 0;">No collections made on this date.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($tx['merchant_transaction_id']); ?></code></td>
                            <td><strong><?php echo htmlspecialchars($tx['borrower_name']); ?></strong></td>
                            <td><code><?php echo htmlspecialchars($tx['loan_account_number']); ?></code></td>
                            <td><code>#<?php echo $tx['installment_number']; ?></code></td>
                            <td><strong>₹<?php echo number_format($tx['amount'], 2); ?></strong></td>
                            <td><code><?php echo htmlspecialchars($tx['phonepe_transaction_id'] ?: '-'); ?></code></td>
                            <td>
                                <span class="badge badge-<?php echo $tx['status'] === 'success' ? 'success' : ($tx['status'] === 'failed' ? 'danger' : 'warning'); ?>">
                                    <?php echo $tx['status']; ?>
                                </span>
                            </td>
                            <td class="text-muted"><?php echo $tx['completed_at'] ? date('H:i:s', strtotime($tx['completed_at'])) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
