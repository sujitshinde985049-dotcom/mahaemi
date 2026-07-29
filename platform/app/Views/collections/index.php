<!-- Collection Transactions History -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Payment Transaction History (PhonePe AutoPay)</span>
    </div>

    <!-- Search/Filter -->
    <form action="<?php echo url('collections'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; flex-wrap: wrap;">
        <input type="text" name="search" class="form-control" placeholder="Search merchant transaction ID or account..." value="<?php echo htmlspecialchars($search); ?>" style="max-width: 350px;">
        
        <select name="status" class="form-control" style="max-width: 180px;">
            <option value="">-- All Status --</option>
            <option value="success" <?php echo $status === 'success' ? 'selected' : ''; ?>>Success</option>
            <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
            <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>Processing</option>
            <option value="notify_sent" <?php echo $status === 'notify_sent' ? 'selected' : ''; ?>>Notified</option>
            <option value="execute_sent" <?php echo $status === 'execute_sent' ? 'selected' : ''; ?>>Execute Sent</option>
        </select>

        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($search !== '' || $status !== ''): ?>
            <a href="<?php echo url('collections'); ?>" class="btn btn-secondary" style="background: none; border-color: transparent;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Merchant Tx ID</th>
                    <th>Borrower Name</th>
                    <th>Loan Account</th>
                    <th>Inst #</th>
                    <th>Amount</th>
                    <th>Retry count</th>
                    <th>Status</th>
                    <th>Settlement ID</th>
                    <th>Timestamp</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="10" class="text-muted" style="text-align: center; padding: 40px 0;">No transactions found matching criteria.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($tx['merchant_transaction_id']); ?></code></td>
                            <td><strong><?php echo htmlspecialchars($tx['borrower_name']); ?></strong></td>
                            <td><code><a href="<?php echo url('loans/' . $tx['loan_id']); ?>" style="color: var(--primary); text-decoration: none;"><?php echo htmlspecialchars($tx['loan_account_number']); ?></a></code></td>
                            <td><code>#<?php echo $tx['installment_number']; ?></code></td>
                            <td><strong>₹<?php echo number_format($tx['amount'], 2); ?></strong></td>
                            <td>
                                <span class="badge" style="background-color: rgba(255,255,255,0.03); border: 1px solid var(--border-glow); font-size: 10px;">
                                    <?php echo $tx['attempt_count']; ?> attempts
                                </span>
                            </td>
                            <td>
                                <?php 
                                    $badgeClass = 'secondary';
                                    if ($tx['status'] === 'success') $badgeClass = 'success';
                                    elseif ($tx['status'] === 'failed') $badgeClass = 'danger';
                                    elseif (in_array($tx['status'], ['processing', 'execute_sent'])) $badgeClass = 'warning';
                                    elseif ($tx['status'] === 'notify_sent') $badgeClass = 'primary';
                                    elseif ($tx['status'] === 'refunded') $badgeClass = 'secondary';
                                ?>
                                <span class="badge badge-<?php echo $badgeClass; ?>">
                                    <?php echo $tx['status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($tx['settlement_id']): ?>
                                    <code><?php echo htmlspecialchars($tx['settlement_id']); ?></code>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?php echo date('d M Y, H:i', strtotime($tx['created_at'])); ?></td>
                            <td>
                                <?php if ($tx['status'] === 'success'): ?>
                                    <form action="<?php echo url('collections/' . $tx['id'] . '/refund'); ?>" method="POST" style="margin: 0;" data-confirm="Are you sure you want to refund this collection payment of ₹<?php echo number_format($tx['amount'], 2); ?> on PhonePe?">
                                        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" style="font-size: 10px; padding: 4px 8px;">
                                            Refund
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
