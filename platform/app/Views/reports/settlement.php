<!-- Settlements Report -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>PhonePe Settlements tracking Report</span>
    </div>

    <!-- Filter Form -->
    <form action="<?php echo url('reports/settlement'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0; max-width: 250px; flex-grow: 1;">
            <label class="form-label" for="settlement_id">Choose Settlement ID</label>
            <select id="settlement_id" name="settlement_id" class="form-control">
                <option value="">-- View All Settlements --</option>
                <?php foreach ($settlement_ids as $id): ?>
                    <option value="<?php echo htmlspecialchars($id); ?>" <?php echo $selected_settlement_id === $id ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($id); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Query</button>
        <?php if ($selected_settlement_id !== ''): ?>
            <a href="<?php echo url('reports/settlement'); ?>" class="btn btn-secondary" style="background: none; border-color: transparent;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Settlement ID</th>
                    <th>Merchant Tx ID</th>
                    <th>PhonePe Tx ID</th>
                    <th>Borrower Name</th>
                    <th>Loan Account</th>
                    <th>Amount Settled</th>
                    <th>Settlement Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="7" class="text-muted" style="text-align: center; padding: 40px 0;">No settled transaction records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td><code><strong><?php echo htmlspecialchars($tx['settlement_id']); ?></strong></code></td>
                            <td><code><?php echo htmlspecialchars($tx['merchant_transaction_id']); ?></code></td>
                            <td><code><?php echo htmlspecialchars($tx['phonepe_transaction_id']); ?></code></td>
                            <td><?php echo htmlspecialchars($tx['borrower_name']); ?></td>
                            <td><code><?php echo htmlspecialchars($tx['loan_account_number']); ?></code></td>
                            <td><strong style="color: var(--success);">₹<?php echo number_format($tx['amount'], 2); ?></strong></td>
                            <td class="text-muted"><?php echo date('d M Y, H:i', strtotime($tx['completed_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
