<!-- Borrowers List -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Active Borrower Records</span>
        <div style="display: flex; gap: 8px;">
            <a href="<?php echo url('borrowers/import'); ?>" class="btn btn-secondary">Bulk Import (CSV)</a>
            <a href="<?php echo url('borrowers/create'); ?>" class="btn btn-primary">+ Add Borrower</a>
        </div>
    </div>

    <!-- Search/Filter -->
    <form action="<?php echo url('borrowers'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px;">
        <input type="text" name="search" class="form-control" placeholder="Search by name, mobile, reference number..." value="<?php echo htmlspecialchars($search); ?>" style="max-width: 400px;">
        <button type="submit" class="btn btn-secondary">Search</button>
        <?php if ($search !== ''): ?>
            <a href="<?php echo url('borrowers'); ?>" class="btn btn-secondary" style="background: none; border-color: transparent;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Ref ID</th>
                    <th>Borrower Name</th>
                    <th>Mobile</th>
                    <th>Email</th>
                    <th>Location</th>
                    <th>Proof Info</th>
                    <th>Active Loans</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($borrowers)): ?>
                    <tr>
                        <td colspan="9" class="text-muted" style="text-align: center; padding: 40px 0;">No borrowers found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($borrowers as $b): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($b['customer_reference_no'] ?: '#'.$b['id']); ?></code></td>
                            <td><strong><?php echo htmlspecialchars($b['full_name']); ?></strong></td>
                            <td><code><?php echo htmlspecialchars($b['mobile_number']); ?></code></td>
                            <td><span style="font-size: 13px;"><?php echo htmlspecialchars($b['email'] ?: '-'); ?></span></td>
                            <td><span style="font-size: 13px;"><?php echo htmlspecialchars(($b['city'] ?: '') . ($b['state'] ? ', '.$b['state'] : '')); ?></span></td>
                            <td>
                                <?php if ($b['id_proof_type']): ?>
                                    <span style="font-size: 12px; text-transform: uppercase;"><?php echo htmlspecialchars($b['id_proof_type']); ?></span>
                                    <span style="font-size: 11px; color: var(--text-muted);"> (x-<?php echo htmlspecialchars($b['id_proof_last4'] ?: ''); ?>)</span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge" style="background-color: rgba(255,255,255,0.03); border: 1px solid var(--border-glow);">
                                    <?php echo $b['active_loans_count']; ?> Loans
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $b['status'] === 'active' ? 'success' : ($b['status'] === 'inactive' ? 'secondary' : 'danger'); ?>">
                                    <?php echo $b['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <a href="<?php echo url('borrowers/' . $b['id']); ?>" class="btn btn-secondary btn-sm">Details</a>
                                    <a href="<?php echo url('borrowers/' . $b['id'] . '/edit'); ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <a href="<?php echo url('loans/create?borrower_id=' . $b['id']); ?>" class="btn btn-primary btn-sm" style="font-size: 11px; padding: 4px 8px;">+ Loan</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
