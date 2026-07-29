<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-glow"></div>
    <div class="card-title">Modify Loan Account operational parameters</div>

    <div style="background-color: rgba(0,0,0,0.15); padding: 14px; border: 1px solid var(--border-glow); border-radius: var(--radius-sm); margin-bottom: 24px;">
        <div style="font-size: 13px; color: var(--text-muted); text-transform: uppercase;">Borrower</div>
        <strong style="font-size: 15px; color: var(--text-primary);"><?php echo htmlspecialchars($borrower['full_name']); ?></strong>
        
        <div style="font-size: 13px; color: var(--text-muted); text-transform: uppercase; margin-top: 10px;">Loan Account</div>
        <strong style="font-size: 15px; color: var(--text-primary);"><code><?php echo htmlspecialchars($loan['loan_account_number']); ?></code></strong>
    </div>

    <form action="<?php echo url('loans/' . $loan['id']); ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">

        <div class="form-group">
            <label class="form-label" for="status">Loan Account Status</label>
            <select id="status" name="status" class="form-control">
                <option value="active" <?php echo $loan['status'] === 'active' ? 'selected' : ''; ?>>Active (Enable EMI Collections)</option>
                <option value="closed" <?php echo $loan['status'] === 'closed' ? 'selected' : ''; ?>>Closed (Paid / Settled)</option>
                <option value="defaulted" <?php echo $loan['status'] === 'defaulted' ? 'selected' : ''; ?>>Defaulted (NPAs)</option>
                <option value="cancelled" <?php echo $loan['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="remarks">Operational Remarks</label>
            <textarea id="remarks" name="remarks" class="form-control" rows="3"><?php echo htmlspecialchars($loan['remarks'] ?? ''); ?></textarea>
        </div>

        <div class="flex-between mt-20" style="justify-content: flex-end; gap: 16px;">
            <a href="<?php echo url('loans/' . $loan['id']); ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
</div>
