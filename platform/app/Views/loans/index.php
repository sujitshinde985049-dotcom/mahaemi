<!-- Loans List -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Loan Ledger Accounts</span>
        <a href="<?php echo url('loans/create'); ?>" class="btn btn-primary">+ Create Loan Account</a>
    </div>

    <!-- Search/Filter -->
    <form action="<?php echo url('loans'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; flex-wrap: wrap;">
        <input type="text" name="search" class="form-control" placeholder="Search account number or borrower..." value="<?php echo htmlspecialchars($search); ?>" style="max-width: 300px;">
        
        <select name="status" class="form-control" style="max-width: 200px;">
            <option value="">-- All Status --</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="closed" <?php echo $status === 'closed' ? 'selected' : ''; ?>>Closed</option>
            <option value="defaulted" <?php echo $status === 'defaulted' ? 'selected' : ''; ?>>Defaulted</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
        </select>

        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($search !== '' || $status !== ''): ?>
            <a href="<?php echo url('loans'); ?>" class="btn btn-secondary" style="background: none; border-color: transparent;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Account Number</th>
                    <th>Borrower Name</th>
                    <th>Loan Type</th>
                    <th>Principal</th>
                    <th>Outstanding</th>
                    <th>EMI Amount</th>
                    <th>Frequency</th>
                    <th>Mandate Status</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loans)): ?>
                    <tr>
                        <td colspan="10" class="text-muted" style="text-align: center; padding: 40px 0;">No loan accounts registered.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loans as $loan): ?>
                        <tr>
                            <td><strong><code><?php echo htmlspecialchars($loan['loan_account_number']); ?></code></strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars($loan['borrower_name']); ?></strong><br>
                                <span class="text-muted" style="font-size: 11px;">📞 <?php echo htmlspecialchars($loan['borrower_mobile']); ?></span>
                            </td>
                            <td><span style="font-size: 13px; text-transform: capitalize;"><?php echo str_replace('_', ' ', $loan['loan_type']); ?></span></td>
                            <td>₹<?php echo number_format($loan['principal_amount'], 2); ?></td>
                            <td>₹<?php echo number_format($loan['outstanding_amount'], 2); ?></td>
                            <td>₹<?php echo number_format($loan['emi_amount'], 2); ?></td>
                            <td><span style="font-size: 12px; text-transform: uppercase; font-weight: 500;"><?php echo $loan['frequency']; ?></span></td>
                            <td>
                                <?php if ($loan['mandate_status'] === 'ACTIVE'): ?>
                                    <span class="badge badge-success" style="font-size: 10px;">🟢 ACTIVE</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary" style="font-size: 10px;">🔴 NO MANDATE</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $loan['status'] === 'active' ? 'success' : ($loan['status'] === 'closed' ? 'secondary' : 'danger'); ?>">
                                    <?php echo $loan['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <a href="<?php echo url('loans/' . $loan['id']); ?>" class="btn btn-secondary btn-sm">Details</a>
                                    <a href="<?php echo url('loans/' . $loan['id'] . '/emi-schedule'); ?>" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 8px;">Schedule</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
