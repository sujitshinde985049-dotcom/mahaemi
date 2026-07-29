<div class="grid-2" style="grid-template-columns: 1fr 2fr; align-items: start;">
    
    <!-- Left column: Borrower Profile Info Card -->
    <div class="card">
        <div class="card-glow"></div>
        <div class="card-title">
            <span>Borrower Profile</span>
            <a href="<?php echo url('borrowers/' . $borrower['id'] . '/edit'); ?>" class="btn btn-secondary btn-sm">Edit</a>
        </div>

        <div style="text-align: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 64px; height: 64px; border-radius: 50px; background-color: var(--primary-glow); border: 2px solid var(--primary); display: inline-flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 12px;">
                👤
            </div>
            <h2 style="font-size: 18px; font-weight: 700;"><?php echo htmlspecialchars($borrower['full_name']); ?></h2>
            <span class="badge badge-<?php echo $borrower['status'] === 'active' ? 'success' : 'danger'; ?>" style="margin-top: 6px;">
                <?php echo strtoupper($borrower['status']); ?>
            </span>
        </div>

        <div style="display: flex; flex-direction: column; gap: 14px; font-size: 13px;">
            <div>
                <span class="text-muted" style="text-transform: uppercase; font-size: 10px;">Reference ID / Member No.</span>
                <div style="font-weight: 600; margin-top: 2px;"><code><?php echo htmlspecialchars($borrower['customer_reference_no'] ?: 'N/A'); ?></code></div>
            </div>

            <div>
                <span class="text-muted" style="text-transform: uppercase; font-size: 10px;">Primary Mobile</span>
                <div style="font-weight: 600; margin-top: 2px;"><code><?php echo htmlspecialchars($borrower['mobile_number']); ?></code></div>
            </div>

            <?php if ($borrower['alternate_mobile']): ?>
                <div>
                    <span class="text-muted" style="text-transform: uppercase; font-size: 10px;">Alternate Mobile</span>
                    <div style="font-weight: 600; margin-top: 2px;"><code><?php echo htmlspecialchars($borrower['alternate_mobile']); ?></code></div>
                </div>
            <?php endif; ?>

            <div>
                <span class="text-muted" style="text-transform: uppercase; font-size: 10px;">Email Address</span>
                <div style="font-weight: 600; margin-top: 2px;"><?php echo htmlspecialchars($borrower['email'] ?: 'N/A'); ?></div>
            </div>

            <div>
                <span class="text-muted" style="text-transform: uppercase; font-size: 10px;">ID Verification Proof</span>
                <div style="font-weight: 600; margin-top: 2px; text-transform: uppercase;">
                    <?php echo htmlspecialchars($borrower['id_proof_type'] ?: 'N/A'); ?>
                    <?php if ($borrower['id_proof_last4']): ?> (x-<?php echo htmlspecialchars($borrower['id_proof_last4']); ?>)<?php endif; ?>
                </div>
            </div>

            <div>
                <span class="text-muted" style="text-transform: uppercase; font-size: 10px;">Address</span>
                <div style="color: var(--text-secondary); margin-top: 2px; line-height: 1.4;">
                    <?php echo htmlspecialchars($borrower['address'] ?: ''); ?><br>
                    <?php echo htmlspecialchars(($borrower['city'] ? $borrower['city'].', ' : '') . ($borrower['state'] ? $borrower['state'].' ' : '') . ($borrower['pincode'] ?: '')); ?>
                </div>
            </div>

            <?php if ($borrower['notes']): ?>
                <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border);">
                    <span class="text-muted" style="text-transform: uppercase; font-size: 10px;">Notes / Remarks</span>
                    <p style="color: var(--text-secondary); margin-top: 4px; line-height: 1.4; font-style: italic;"><?php echo htmlspecialchars($borrower['notes']); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right column: Loan Accounts List Card -->
    <div class="card">
        <div class="card-title">
            <span>Loan Accounts Ledger</span>
            <a href="<?php echo url('loans/create?borrower_id=' . $borrower['id']); ?>" class="btn btn-primary btn-sm">+ Create Loan</a>
        </div>

        <div class="table-responsive" style="margin-top: 16px;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Loan Account</th>
                        <th>Loan Type</th>
                        <th>Principal</th>
                        <th>Outstanding Balance</th>
                        <th>EMI Amount</th>
                        <th>EMI Progress</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($loans)): ?>
                        <tr>
                            <td colspan="8" class="text-muted" style="text-align: center; padding: 40px 0;">No loan accounts registered under this borrower.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($loans as $loan): ?>
                            <tr>
                                <td><strong><code><?php echo htmlspecialchars($loan['loan_account_number']); ?></code></strong></td>
                                <td><span style="font-size: 13px; text-transform: capitalize;"><?php echo str_replace('_', ' ', $loan['loan_type']); ?></span></td>
                                <td>₹<?php echo number_format($loan['principal_amount'], 2); ?></td>
                                <td>₹<?php echo number_format($loan['outstanding_amount'], 2); ?></td>
                                <td>₹<?php echo number_format($loan['emi_amount'], 2); ?></td>
                                <td>
                                    <span style="font-size: 13px; font-weight: 500;">
                                        <?php echo $loan['paid_installments']; ?> / <?php echo $loan['total_installments']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $loan['status'] === 'active' ? 'success' : ($loan['status'] === 'closed' ? 'secondary' : 'danger'); ?>">
                                        <?php echo $loan['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?php echo url('loans/' . $loan['id']); ?>" class="btn btn-secondary btn-sm">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
