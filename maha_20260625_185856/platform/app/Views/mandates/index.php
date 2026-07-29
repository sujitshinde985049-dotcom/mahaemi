<!-- Mandates List -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>AutoPay Mandates List</span>
    </div>

    <!-- Search/Filter -->
    <form action="<?php echo url('mandates'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px; flex-wrap: wrap;">
        <input type="text" name="search" class="form-control" placeholder="Search account, borrower, or merchant ID..." value="<?php echo htmlspecialchars($search); ?>" style="max-width: 350px;">
        
        <select name="status" class="form-control" style="max-width: 180px;">
            <option value="">-- All Status --</option>
            <option value="ACTIVE" <?php echo $status === 'ACTIVE' ? 'selected' : ''; ?>>Active</option>
            <option value="CREATED" <?php echo $status === 'CREATED' ? 'selected' : ''; ?>>Created</option>
            <option value="PENDING" <?php echo $status === 'PENDING' ? 'selected' : ''; ?>>Pending</option>
            <option value="CANCELLED" <?php echo $status === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
            <option value="DECLINED" <?php echo $status === 'DECLINED' ? 'selected' : ''; ?>>Declined</option>
            <option value="REVOKED" <?php echo $status === 'REVOKED' ? 'selected' : ''; ?>>Revoked</option>
        </select>

        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($search !== '' || $status !== ''): ?>
            <a href="<?php echo url('mandates'); ?>" class="btn btn-secondary" style="background: none; border-color: transparent;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Merchant Sub ID</th>
                    <th>Borrower Name</th>
                    <th>Loan Account</th>
                    <th>Max Debit limit</th>
                    <th>Frequency</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mandates)): ?>
                    <tr>
                        <td colspan="8" class="text-muted" style="text-align: center; padding: 40px 0;">No mandates registered.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($mandates as $m): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($m['merchant_subscription_id']); ?></code></td>
                            <td><strong><?php echo htmlspecialchars($m['borrower_name']); ?></strong></td>
                            <td><strong><code><?php echo htmlspecialchars($m['loan_account_number']); ?></code></strong></td>
                            <td>₹<?php echo number_format($m['max_amount'], 2); ?></td>
                            <td><span style="font-size: 12px; text-transform: uppercase; font-weight: 500;"><?php echo $m['frequency']; ?></span></td>
                            <td><?php echo date('d M Y', strtotime($m['valid_upto'])); ?></td>
                            <td>
                                <?php 
                                    $badgeClass = 'secondary';
                                    if ($m['status'] === 'ACTIVE') $badgeClass = 'success';
                                    elseif (in_array($m['status'], ['FAILED', 'DECLINED', 'REVOKED', 'CANCELLED'])) $badgeClass = 'danger';
                                    elseif (in_array($m['status'], ['CREATED', 'PENDING'])) $badgeClass = 'warning';
                                ?>
                                <span class="badge badge-<?php echo $badgeClass; ?>">
                                    <?php echo $m['status']; ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo url('mandates/' . $m['id']); ?>" class="btn btn-secondary btn-sm">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
