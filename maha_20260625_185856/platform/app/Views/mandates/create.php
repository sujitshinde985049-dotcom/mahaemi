<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-glow"></div>
    <div class="card-title">Setup AutoPay Mandate Link</div>

    <div style="background-color: rgba(255, 255, 255, 0.01); border: 1px solid var(--border-glow); padding: 14px; border-radius: var(--radius-sm); margin-bottom: 24px;">
        <h3 style="font-size: 13px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;">Target Account Profile</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 14px;">
            <div>
                Borrower: <strong><?php echo htmlspecialchars($borrower['full_name']); ?></strong><br>
                Mobile: <strong><code><?php echo htmlspecialchars($borrower['mobile_number']); ?></code></strong>
            </div>
            <div>
                Loan Account: <strong><code><?php echo htmlspecialchars($loan['loan_account_number']); ?></code></strong><br>
                EMI Amount: <strong style="color: var(--primary);">₹<?php echo number_format($loan['emi_amount'], 2); ?></strong>
            </div>
        </div>
    </div>

    <form action="<?php echo url('mandates'); ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
        <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="max_amount">Maximum Debit Limit * (INR)</label>
                <input type="number" step="0.01" id="max_amount" name="max_amount" class="form-control" value="<?php echo htmlspecialchars($loan['emi_amount']); ?>" required>
                <span style="font-size: 11px; color: var(--text-muted);">Must be greater than or equal to EMI amount</span>
                <?php if (isset($errors['max_amount'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['max_amount'][0]; ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="recurring_count">Total Debits Allowed * (installments)</label>
                <input type="number" id="recurring_count" name="recurring_count" class="form-control" value="<?php echo htmlspecialchars($loan['total_installments']); ?>" required>
                <?php if (isset($errors['recurring_count'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['recurring_count'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="valid_from">Mandate Active From *</label>
                <input type="date" id="valid_from" name="valid_from" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                <?php if (isset($errors['valid_from'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['valid_from'][0]; ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="valid_upto">Mandate Expiry Date *</label>
                <input type="date" id="valid_upto" name="valid_upto" class="form-control" value="<?php echo htmlspecialchars($loan['end_date']); ?>" required>
                <?php if (isset($errors['valid_upto'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['valid_upto'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div style="background-color: rgba(6, 182, 212, 0.02); padding: 12px; border-radius: var(--radius-sm); border: 1px solid rgba(6, 182, 212, 0.1); font-size: 12px; color: var(--text-secondary); margin-bottom: 24px; line-height: 1.4;">
            ℹ <strong>AutoPay Flow (Penny Drop verification):</strong> Upon submission, Mahacred registers the mandate with PhonePe. A redirection URL will be generated. The borrower must click the link or scan the QR code to approve the AutoPay mandate in their PhonePe app. A ₹1 or mock authorization verification will occur.
        </div>

        <div class="flex-between mt-20" style="justify-content: flex-end; gap: 16px;">
            <a href="<?php echo url('loans/' . $loan['id']); ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Generate Mandate Registration Link</button>
        </div>
    </form>
</div>
