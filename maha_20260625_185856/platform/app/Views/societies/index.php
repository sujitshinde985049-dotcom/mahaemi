<!-- Societies List (Super Admin only) -->
<div class="card">
    <div class="card-glow"></div>
    <div class="card-title">
        <span>Cooperative Credit Societies / NBFCs</span>
        <a href="<?php echo url('societies/create'); ?>" class="btn btn-primary">+ Add Institution</a>
    </div>

    <!-- Search/Filter -->
    <form action="<?php echo url('societies'); ?>" method="GET" style="margin-bottom: 24px; display: flex; gap: 12px;">
        <input type="text" name="search" class="form-control" placeholder="Search by name or code..." value="<?php echo htmlspecialchars($search); ?>" style="max-width: 400px;">
        <button type="submit" class="btn btn-secondary">Search</button>
        <?php if ($search !== ''): ?>
            <a href="<?php echo url('societies'); ?>" class="btn btn-secondary" style="background: none; border-color: transparent;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Legal Details</th>
                    <th>Borrowers</th>
                    <th>Loans</th>
                    <th>MID Status</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($societies)): ?>
                    <tr>
                        <td colspan="8" class="text-muted" style="text-align: center; padding: 40px 0;">No societies matched your query.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($societies as $soc): ?>
                        <tr id="soc-row-<?php echo $soc['id']; ?>">
                            <td><code><?php echo htmlspecialchars($soc['code']); ?></code></td>
                            <td>
                                <strong><?php echo htmlspecialchars($soc['name']); ?></strong><br>
                                <span class="text-muted" style="font-size: 11px;"><?php echo htmlspecialchars($soc['city'] . ', ' . $soc['state']); ?></span>
                            </td>
                            <td>
                                <span style="font-size: 12px;"><?php echo htmlspecialchars($soc['registration_number'] ?: 'N/A'); ?></span><br>
                                <span class="text-muted" style="font-size: 11px;"><?php echo ucfirst($soc['institution_type']); ?></span>
                            </td>
                            <td><?php echo $soc['borrower_count']; ?></td>
                            <td><?php echo $soc['loan_count']; ?></td>
                            <td>
                                <?php if ($soc['phonepe_merchant_id']): ?>
                                    <code><?php echo htmlspecialchars($soc['phonepe_merchant_id']); ?></code>
                                <?php else: ?>
                                    <span style="color: var(--danger); font-size: 11px; font-weight: 600;">⚠️ NOT CONFIGURED</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $soc['status'] === 'active' ? 'success' : 'danger'; ?>" id="status-badge-<?php echo $soc['id']; ?>">
                                    <?php echo $soc['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <a href="<?php echo url('societies/' . $soc['id']); ?>" class="btn btn-secondary btn-sm">Details</a>
                                    <a href="<?php echo url('societies/' . $soc['id'] . '/edit'); ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <button class="btn btn-secondary btn-sm btn-toggle-status" data-id="<?php echo $soc['id']; ?>" style="border-color: rgba(255,255,255,0.05);">
                                        Toggle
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
document.addEventListener('DOMContentLoaded', () => {
    const toggleButtons = document.querySelectorAll('.btn-toggle-status');
    toggleButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const id = btn.getAttribute('data-id');
            
            if (confirm("Are you sure you want to toggle this institution's operational status?")) {
                const formData = new FormData();
                formData.append('_csrf_token', '<?php echo $csrfToken; ?>');

                fetch(`<?php echo url('societies/'); ?>${id}/toggle-status`, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message, 'success');
                        // Reload row locally or reload page
                        setTimeout(() => { location.reload(); }, 1000);
                    } else {
                        showToast(data.message, 'error');
                    }
                })
                .catch(err => {
                    showToast('Network error during toggling status.', 'error');
                });
            }
        });
    });
});
</script>
