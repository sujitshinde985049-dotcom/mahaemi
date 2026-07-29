<div class="card" style="max-width: 900px; margin: 0 auto;">
    <div class="card-title">
        <span>EMI Repayment Schedule Ledger</span>
        <div>
            <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Print Schedule</button>
            <a href="<?php echo url('loans/' . $loan['id']); ?>" class="btn btn-secondary btn-sm">Back to Loan</a>
        </div>
    </div>

    <!-- Loan details block -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin: 20px 0; padding: 16px; background-color: rgba(255,255,255,0.01); border: 1px solid var(--border-glow); border-radius: var(--radius-sm); font-size: 13px;">
        <div>
            <span class="text-muted">Borrower Name</span><br>
            <strong><?php echo htmlspecialchars($borrower['full_name']); ?></strong>
        </div>
        <div>
            <span class="text-muted">Loan Account</span><br>
            <strong><code><?php echo htmlspecialchars($loan['loan_account_number']); ?></code></strong>
        </div>
        <div>
            <span class="text-muted">Principal Amount</span><br>
            <strong>₹<?php echo number_format($loan['principal_amount'], 2); ?></strong>
        </div>
        <div>
            <span class="text-muted">EMI Amount</span><br>
            <strong style="color: var(--primary);">₹<?php echo number_format($loan['emi_amount'], 2); ?></strong>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Installment #</th>
                    <th>Due Date</th>
                    <th>EMI Amount</th>
                    <th>Penalty</th>
                    <th>Total Due</th>
                    <th>Paid Amount</th>
                    <th>Paid At</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedules as $emi): ?>
                    <tr>
                        <td><strong>#<?php echo $emi['installment_number']; ?></strong></td>
                        <td><?php echo date('d M Y', strtotime($emi['due_date'])); ?></td>
                        <td>₹<?php echo number_format($emi['emi_amount'], 2); ?></td>
                        <td style="color: var(--danger);">₹<?php echo number_format($emi['penalty_amount'], 2); ?></td>
                        <td><strong>₹<?php echo number_format($emi['total_due'], 2); ?></strong></td>
                        <td style="color: var(--success);">₹<?php echo number_format($emi['paid_amount'], 2); ?></td>
                        <td class="text-muted"><?php echo $emi['paid_at'] ? date('d M Y H:i', strtotime($emi['paid_at'])) : '-'; ?></td>
                        <td>
                            <?php 
                                $badgeClass = 'secondary';
                                if ($emi['status'] === 'paid') $badgeClass = 'success';
                                elseif ($emi['status'] === 'failed' || $emi['status'] === 'overdue') $badgeClass = 'danger';
                                elseif ($emi['status'] === 'notified') $badgeClass = 'primary';
                                elseif ($emi['status'] === 'collection_initiated') $badgeClass = 'warning';
                                elseif ($emi['status'] === 'due') $badgeClass = 'info';
                            ?>
                            <span class="badge badge-<?php echo $badgeClass; ?>">
                                <?php echo $emi['status']; ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
