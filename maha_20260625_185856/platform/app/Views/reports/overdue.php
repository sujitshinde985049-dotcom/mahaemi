<!-- Overdue EMIs Report -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Overdue Installments Audit Report</span>
        <a href="<?php echo url('reports/export/overdue'); ?>" class="btn btn-primary btn-sm">📥 Export as CSV</a>
    </div>

    <div style="background-color: rgba(239, 68, 68, 0.02); border: 1px solid rgba(239, 68, 68, 0.1); padding: 14px; border-radius: var(--radius-sm); font-size: 13px; color: var(--text-secondary); margin-bottom: 24px;">
        ⚠️ <strong>Overdue accounts:</strong> The list below displays all pending installments where the due date is in the past. This list is updated nightly by the system's overdue-marker script.
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Borrower Name</th>
                    <th>Mobile</th>
                    <th>Loan Account</th>
                    <th>Inst #</th>
                    <th>Due Date</th>
                    <th>EMI Amount</th>
                    <th>Penalty</th>
                    <th>Total Due</th>
                    <th>Overdue Days</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($overdues)): ?>
                    <tr>
                        <td colspan="10" class="text-muted" style="text-align: center; padding: 40px 0;">No overdue installments currently recorded. Great job!</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($overdues as $ov): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($ov['borrower_name']); ?></strong></td>
                            <td><code><?php echo htmlspecialchars($ov['mobile_number']); ?></code></td>
                            <td><code><a href="<?php echo url('loans/' . $ov['loan_id']); ?>" style="color: var(--primary); text-decoration: none;"><?php echo htmlspecialchars($ov['loan_account_number']); ?></a></code></td>
                            <td><code>#<?php echo $ov['installment_number']; ?></code></td>
                            <td style="color: var(--danger); font-weight: 500;"><?php echo date('d M Y', strtotime($ov['due_date'])); ?></td>
                            <td>₹<?php echo number_format($ov['emi_amount'], 2); ?></td>
                            <td>₹<?php echo number_format($ov['penalty_amount'], 2); ?></td>
                            <td><strong>₹<?php echo number_format($ov['total_due'], 2); ?></strong></td>
                            <td>
                                <span class="badge badge-danger" style="font-weight: bold;">
                                    <?php echo $ov['overdue_days']; ?> days
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo url('loans/' . $ov['loan_id']); ?>" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 8px;">View Loan</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
