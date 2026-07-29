<!-- Failed Collections List -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Failed AutoPay Collections Queue</span>
    </div>

    <div style="background-color: rgba(239, 68, 68, 0.02); border: 1px solid rgba(239, 68, 68, 0.1); padding: 14px; border-radius: var(--radius-sm); font-size: 13px; color: var(--text-secondary); margin-bottom: 24px;">
        ⚠️ <strong>Collection Failures:</strong> Below are installments that encountered debit errors (e.g. Insufficient Funds, Revoked Mandates, Network Timeouts). You can re-attempt collection if the borrower's mandate is active, or manually log a cash receipt if paid offline.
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
                    <th>Remarks</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($emis)): ?>
                    <tr>
                        <td colspan="9" class="text-muted" style="text-align: center; padding: 40px 0;">No failed collections currently pending.</td>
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
                                    <span class="badge badge-secondary" style="font-size: 10px;">🔴 INVALID/NONE</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted" style="font-size: 12px; max-width: 200px; word-break: break-word;">
                                <?php echo htmlspecialchars($emi['remarks'] ?: 'Debit failed'); ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <?php if ($emi['mandate_status'] === 'ACTIVE'): ?>
                                        <form action="<?php echo url('collections/' . $emi['id'] . '/retry'); ?>" method="POST" style="margin: 0;">
                                            <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
                                            <button type="submit" class="btn btn-primary btn-sm" style="font-size: 11px; padding: 4px 10px;" data-confirm="Instantly request PhonePe to re-attempt debit for this installment?">
                                                Retry Debit
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <button onclick="markPaidManually(<?php echo $emi['id']; ?>)" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 10px;">
                                        Mark Cash
                                    </button>
                                </div>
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
    const reason = prompt("Please enter the receipt reference details or offline payment remarks:");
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
