<!-- Borrower Ledger Report -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">Borrower Ledger History Report</div>

    <!-- Filter Form -->
    <form action="<?php echo url('reports/borrower'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0; max-width: 350px; flex-grow: 1;">
            <label class="form-label" for="borrower_id">Choose Borrower Account</label>
            <select id="borrower_id" name="borrower_id" class="form-control" required>
                <option value="">-- Choose Profile --</option>
                <?php foreach ($borrowers as $b): ?>
                    <option value="<?php echo $b['id']; ?>" <?php echo (int)$selected_borrower_id === (int)$b['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($b['full_name']); ?> (📞 <?php echo htmlspecialchars($b['mobile_number']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Fetch Ledger</button>
    </form>

    <?php if ($selected_borrower): ?>
        <div style="background-color: rgba(255,255,255,0.01); border: 1px solid var(--border-glow); padding: 16px; border-radius: var(--radius-sm); margin-bottom: 24px;">
            <div style="font-size: 13px; color: var(--text-muted); text-transform: uppercase;">Selected Borrower Ledger</div>
            <h2 style="font-size: 18px; font-weight: 700; margin-top: 4px;"><?php echo htmlspecialchars($selected_borrower['full_name']); ?></h2>
            <div style="font-size: 13px; color: var(--text-secondary); margin-top: 4px;">
                Mobile: <code><?php echo htmlspecialchars($selected_borrower['mobile_number']); ?></code> | 
                Ref: <code><?php echo htmlspecialchars($selected_borrower['customer_reference_no'] ?: '#'.$selected_borrower['id']); ?></code>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Merchant Tx ID</th>
                        <th>Loan Account</th>
                        <th>Inst #</th>
                        <th>Amount</th>
                        <th>PhonePe Tx ID</th>
                        <th>Status</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="7" class="text-muted" style="text-align: center; padding: 40px 0;">No collections transactions found for this borrower.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($tx['merchant_transaction_id']); ?></code></td>
                                <td><code><?php echo htmlspecialchars($tx['loan_account_number']); ?></code></td>
                                <td><code>#<?php echo $tx['installment_number']; ?></code></td>
                                <td><strong>₹<?php echo number_format($tx['amount'], 2); ?></strong></td>
                                <td><code><?php echo htmlspecialchars($tx['phonepe_transaction_id'] ?: '-'); ?></code></td>
                                <td>
                                    <span class="badge badge-<?php echo $tx['status'] === 'success' ? 'success' : ($tx['status'] === 'failed' ? 'danger' : 'warning'); ?>">
                                        <?php echo $tx['status']; ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?php echo date('d M Y, H:i', strtotime($tx['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="text-muted" style="text-align: center; padding: 60px 0;">
            Please choose a borrower account above to generate their transaction ledger logs.
        </div>
    <?php endif; ?>
</div>
