<!-- Mandates Report -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>AutoPay Mandates Audit Report</span>
        <a href="<?php echo url('reports/export/mandates'); ?>" class="btn btn-primary btn-sm">📥 Export as CSV</a>
    </div>

    <!-- Filter Form -->
    <form action="<?php echo url('reports/mandate'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0; max-width: 200px;">
            <label class="form-label" for="status">Filter by Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">-- All --</option>
                <option value="ACTIVE" <?php echo $selected_status === 'ACTIVE' ? 'selected' : ''; ?>>Active</option>
                <option value="CREATED" <?php echo $selected_status === 'CREATED' ? 'selected' : ''; ?>>Created</option>
                <option value="PENDING" <?php echo $selected_status === 'PENDING' ? 'selected' : ''; ?>>Pending</option>
                <option value="CANCELLED" <?php echo $selected_status === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
                <option value="DECLINED" <?php echo $selected_status === 'DECLINED' ? 'selected' : ''; ?>>Declined</option>
                <option value="REVOKED" <?php echo $selected_status === 'REVOKED' ? 'selected' : ''; ?>>Revoked</option>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Query</button>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Merchant Sub ID</th>
                    <th>PhonePe Sub ID</th>
                    <th>Borrower Name</th>
                    <th>Loan Account</th>
                    <th>Max Debit limit</th>
                    <th>Frequency</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mandates)): ?>
                    <tr>
                        <td colspan="8" class="text-muted" style="text-align: center; padding: 40px 0;">No mandates found matching criteria.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($mandates as $m): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($m['merchant_subscription_id']); ?></code></td>
                            <td><code><?php echo htmlspecialchars($m['phonepe_subscription_id'] ?: 'Pending'); ?></code></td>
                            <td>
                                <strong><?php echo htmlspecialchars($m['borrower_name']); ?></strong><br>
                                <span class="text-muted" style="font-size: 11px;">📞 <?php echo htmlspecialchars($m['mobile_number']); ?></span>
                            </td>
                            <td><code><?php echo htmlspecialchars($m['loan_account_number']); ?></code></td>
                            <td>₹<?php echo number_format($m['max_amount'], 2); ?></td>
                            <td><span style="font-size: 12px; text-transform: uppercase; font-weight: 500;"><?php echo $m['frequency']; ?></span></td>
                            <td><?php echo date('d M Y', strtotime($m['valid_upto'])); ?></td>
                            <td>
                                <?php 
                                    $badgeClass = 'secondary';
                                    if ($m['status'] === 'ACTIVE') $badgeClass = 'success';
                                    elseif (in_array($m['status'], ['FAILED', 'DECLINED', 'REVOKED', 'CANCELLED'])) $badgeClass = 'danger';
                                    elseif (in_array($m['status'], ['CREATED', 'PENDING'])) $badgeClass = 'warning';
                                ?>
                                <span class="badge badge-<?php echo $badgeClass; ?>">
                                    <?php echo $m['status']; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
