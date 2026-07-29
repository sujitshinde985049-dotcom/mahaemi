<!-- Today's Collections Queue -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Today's Due EMI Repayment Queue (<?php echo date('d F Y', strtotime($today)); ?>)</span>
    </div>

    <div style="background-color: rgba(124,58,237,0.02); border: 1px solid var(--border-accent); padding: 14px; border-radius: var(--radius-sm); font-size: 13px; color: var(--text-secondary); margin-bottom: 24px; line-height: 1.4;">
        ℹ <strong>Daily Automation Cron:</strong> The Mahacred system automatically queries this queue at 6:00 AM IST. Pre-notifications are automatically dispatched 2 days prior to the due date, and debits are executed on the due date. The manual triggers below can override or force trigger collections if necessary.
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Borrower Name</th>
                    <th>Loan Account</th>
                    <th>Inst #</th>
                    <th>Due Date</th>
                    <th>EMI Amount</th>
                    <th>Total Due</th>
                    <th>Mandate Status</th>
                    <th>Queue status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($emis)): ?>
                    <tr>
                        <td colspan="9" class="text-muted" style="text-align: center; padding: 40px 0;">No installments due today.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($emis as $emi): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($emi['borrower_name']); ?></strong><br>
                                <span class="text-muted" style="font-size: 11px;">📞 <?php echo htmlspecialchars($emi['mobile_number']); ?></span>
                            </td>
                            <td><code><a href="<?php echo url('loans/' . $emi['loan_id']); ?>" style="color: var(--primary); text-decoration: none;"><?php echo htmlspecialchars($emi['loan_account_number']); ?></a></code></td>
                            <td><code>#<?php echo $emi['installment_number']; ?></code></td>
                            <td><?php echo date('d M Y', strtotime($emi['due_date'])); ?></td>
                            <td>₹<?php echo number_format($emi['emi_amount'], 2); ?></td>
                            <td><strong>₹<?php echo number_format($emi['total_due'], 2); ?></strong></td>
                            <td>
                                <?php if ($emi['mandate_status'] === 'ACTIVE'): ?>
                                    <span class="badge badge-success" style="font-size: 10px;">🟢 ACTIVE</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary" style="font-size: 10px;">🔴 NO MANDATE</span>
                                <?php endif; ?>
                            </td>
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
                            <td>
                                <?php if ($emi['status'] !== 'paid'): ?>
                                    <div style="display: flex; gap: 8px;">
                                        <?php if ($emi['mandate_status'] === 'ACTIVE'): ?>
                                            <form action="<?php echo url('collections/' . $emi['id'] . '/retry'); ?>" method="POST" style="margin: 0;">
                                                <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
                                                <button type="submit" class="btn btn-primary btn-sm" style="font-size: 11px; padding: 4px 10px;" data-confirm="Instantly request PhonePe to debit fund for this borrower?">
                                                    Debit Now
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <button onclick="markPaidManually(<?php echo $emi['id']; ?>)" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 10px;">
                                            Mark Cash
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--success); font-size: 12px; font-weight: 600;">✓ COLLECTED</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function markPaidManually(id) {
    const reason = prompt("Please enter the payment receipt reference or cash record comments:");
    if (reason === null) return;
    
    const cleanReason = reason.trim();
    if (cleanReason === "") {
        alert("Payment reference cannot be empty.");
        return;
    }
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `<?php echo url('collections/'); ?>${id}/mark-paid`;
    
    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '_csrf_token';
    csrfInput.value = '<?php echo $csrfToken; ?>';
    form.appendChild(csrfInput);

    const reasonInput = document.createElement('input');
    reasonInput.type = 'hidden';
    reasonInput.name = 'reason';
    reasonInput.value = cleanReason;
    form.appendChild(reasonInput);

    document.body.appendChild(form);
    form.submit();
}
</script>
