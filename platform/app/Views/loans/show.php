<!-- Loan Details -->
<div class="flex-between mb-20">
    <h1 style="font-size: 24px; font-weight: 700;">Loan Account: <?php echo htmlspecialchars($loan['loan_account_number']); ?></h1>
    <div>
        <a href="<?php echo url('loans/' . $loan['id'] . '/edit'); ?>" class="btn btn-secondary btn-sm">Edit Parameters</a>
        <a href="<?php echo url('loans'); ?>" class="btn btn-secondary btn-sm">Back to List</a>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: 2fr 1fr; align-items: start; gap: 24px;">
    
    <!-- Left Column: Core Loan ledger details -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        <div class="card">
            <div class="card-glow"></div>
            <div class="card-title">Loan Parameters & Ledger</div>

            <!-- Borrower Reference -->
            <div style="padding: 14px; background-color: rgba(255,255,255,0.01); border: 1px solid var(--border-glow); border-radius: var(--radius-sm); margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted);">Borrower Profile</span>
                    <div style="font-size: 16px; font-weight: 600; margin-top: 2px;">
                        <?php echo htmlspecialchars($borrower['full_name']); ?>
                    </div>
                    <span class="text-muted" style="font-size: 12px;">📞 <?php echo htmlspecialchars($borrower['mobile_number']); ?></span>
                </div>
                <a href="<?php echo url('borrowers/' . $borrower['id']); ?>" class="btn btn-secondary btn-sm">Profile Details</a>
            </div>

            <!-- Metrics grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 16px; margin-bottom: 24px;">
                <div>
                    <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Principal Amount</span>
                    <div style="font-size: 18px; font-weight: 700; margin-top: 2px;">₹<?php echo number_format($loan['principal_amount'], 2); ?></div>
                </div>
                
                <div>
                    <span class="text-muted" style="font-size: 10px; text-transform: uppercase; color: var(--success);">Outstanding Balance</span>
                    <div style="font-size: 18px; font-weight: 700; margin-top: 2px; color: var(--success);">₹<?php echo number_format($loan['outstanding_amount'], 2); ?></div>
                </div>

                <div>
                    <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Installment EMI</span>
                    <div style="font-size: 18px; font-weight: 700; margin-top: 2px; color: var(--primary);">₹<?php echo number_format($loan['emi_amount'], 2); ?></div>
                </div>

                <div>
                    <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">EMI Progress</span>
                    <div style="font-size: 18px; font-weight: 700; margin-top: 2px;">
                        <?php echo $loan['paid_installments']; ?> / <?php echo $loan['total_installments']; ?>
                    </div>
                </div>
            </div>

            <!-- Details list -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; font-size: 13px; border-top: 1px solid var(--border); padding-top: 20px;">
                <div>
                    <span class="text-muted">Loan Type:</span> <strong style="text-transform: capitalize;"><?php echo str_replace('_', ' ', $loan['loan_type']); ?></strong>
                </div>
                <div>
                    <span class="text-muted">Interest Rate:</span> <strong><?php echo $loan['interest_rate'] ? $loan['interest_rate'] . '%' : 'Interest Free'; ?></strong>
                </div>
                <div>
                    <span class="text-muted">Collection Frequency:</span> <strong style="text-transform: uppercase;"><?php echo $loan['frequency']; ?></strong>
                </div>
                <div>
                    <span class="text-muted">Monthly Due Day:</span> <strong><?php echo $loan['due_day'] ?: 'N/A'; ?></strong>
                </div>
                <div>
                    <span class="text-muted">Start Date:</span> <strong><?php echo date('d M Y', strtotime($loan['start_date'])); ?></strong>
                </div>
                <div>
                    <span class="text-muted">End Expiry Date:</span> <strong><?php echo $loan['end_date'] ? date('d M Y', strtotime($loan['end_date'])) : 'N/A'; ?></strong>
                </div>
                <div>
                    <span class="text-muted">Overdue EMIs count:</span> <strong style="color: var(--danger);"><?php echo $loan['overdue_installments']; ?> Overdues</strong>
                </div>
                <div>
                    <span class="text-muted">Operational Status:</span>
                    <span class="badge badge-<?php echo $loan['status'] === 'active' ? 'success' : ($loan['status'] === 'closed' ? 'secondary' : 'danger'); ?>" style="font-size: 9px; padding: 2px 6px;">
                        <?php echo strtoupper($loan['status']); ?>
                    </span>
                </div>
            </div>

            <?php if ($loan['remarks']): ?>
                <div style="margin-top: 20px; padding: 12px; background-color: rgba(0,0,0,0.1); border-radius: var(--radius-sm); font-size: 13px; font-style: italic; color: var(--text-secondary);">
                    <strong>Remarks:</strong> <?php echo htmlspecialchars($loan['remarks']); ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- EMI schedules -->
        <div class="card">
            <div class="card-title">EMI Schedules</div>
            
            <div class="table-responsive">
                <table class="table" style="font-size: 13px;">
                    <thead>
                        <tr>
                            <th>Inst #</th>
                            <th>Due Date</th>
                            <th>EMI due</th>
                            <th>Penalty</th>
                            <th>Total Due</th>
                            <th>Amount Paid</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $emi): ?>
                            <tr>
                                <td><code>#<?php echo $emi['installment_number']; ?></code></td>
                                <td><?php echo date('d M Y', strtotime($emi['due_date'])); ?></td>
                                <td>₹<?php echo number_format($emi['emi_amount'], 2); ?></td>
                                <td style="color: var(--danger);">₹<?php echo number_format($emi['penalty_amount'], 2); ?></td>
                                <td><strong>₹<?php echo number_format($emi['total_due'], 2); ?></strong></td>
                                <td style="color: var(--success);">₹<?php echo number_format($emi['paid_amount'], 2); ?></td>
                                <td>
                                    <?php 
                                        $badgeClass = 'secondary';
                                        if ($emi['status'] === 'paid') $badgeClass = 'success';
                                        elseif ($emi['status'] === 'failed' || $emi['status'] === 'overdue') $badgeClass = 'danger';
                                        elseif ($emi['status'] === 'notified') $badgeClass = 'primary';
                                        elseif ($emi['status'] === 'collection_initiated') $badgeClass = 'warning';
                                        elseif ($emi['status'] === 'due') $badgeClass = 'info';
                                    ?>
                                    <span class="badge badge-<?php echo $badgeClass; ?>">
                                        <?php echo $emi['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($emi['status'] !== 'paid'): ?>
                                        <div style="display: flex; gap: 4px;">
                                            <?php if ($mandate && $mandate['status'] === 'ACTIVE'): ?>
                                                <form action="<?php echo url('collections/' . $emi['id'] . '/retry'); ?>" method="POST" style="margin: 0;">
                                                    <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
                                                    <button type="submit" class="btn btn-primary btn-sm" style="font-size: 10px; padding: 4px 8px;" data-confirm="Trigger PhonePe debit collection request for this installment?">
                                                        AutoPay Debit
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <button onclick="markPaidManually(<?php echo $emi['id']; ?>)" class="btn btn-secondary btn-sm" style="font-size: 10px; padding: 4px 8px;">
                                                Mark Cash
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size: 11px;">Paid: <?php echo date('d M y', strtotime($emi['paid_at'])); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: AutoPay Mandate Status and Recent payments history -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        
        <!-- Mandate Card -->
        <div class="card" style="margin-bottom: 0;">
            <div class="card-title">AutoPay Mandate</div>
            
            <?php if (!$mandate): ?>
                <div style="text-align: center; padding: 24px 0;">
                    <div style="font-size: 32px; margin-bottom: 12px;">🖋️</div>
                    <p class="text-muted" style="font-size: 13px; margin-bottom: 16px;">No active AutoPay mandate configured for this loan account.</p>
                    <a href="<?php echo url('mandates/create?loan_id=' . $loan['id']); ?>" class="btn btn-primary" style="width: 100%;">Create Mandate Link</a>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 12px; font-size: 13px; margin-top: 10px;">
                    <div class="flex-between">
                        <span class="text-muted">Mandate Status:</span>
                        <span class="badge badge-<?php echo $mandate['status'] === 'ACTIVE' ? 'success' : 'warning'; ?>">
                            <?php echo $mandate['status']; ?>
                        </span>
                    </div>

                    <div>
                        <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Merchant Sub ID</span>
                        <div style="font-weight: 600; font-size: 12px;"><code><?php echo htmlspecialchars($mandate['merchant_subscription_id']); ?></code></div>
                    </div>

                    <div>
                        <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Max Debit limit</span>
                        <div style="font-weight: 600;">₹<?php echo number_format($mandate['max_amount'], 2); ?></div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 12px; border-top: 1px solid var(--border); padding-top: 12px;">
                        <div>
                            <span class="text-muted">Expiry Date:</span><br>
                            <strong><?php echo date('d M Y', strtotime($mandate['valid_upto'])); ?></strong>
                        </div>
                        <div>
                            <span class="text-muted">Frequency:</span><br>
                            <strong><?php echo $mandate['frequency']; ?></strong>
                        </div>
                    </div>

                    <div style="border-top: 1px solid var(--border); padding-top: 16px; display: flex; flex-direction: column; gap: 8px;">
                        <a href="<?php echo url('mandates/' . $mandate['id']); ?>" class="btn btn-secondary btn-sm" style="width: 100%;">View Mandate QR</a>
                        
                        <form action="<?php echo url('mandates/' . $mandate['id'] . '/refresh-status'); ?>" method="POST" style="margin: 0; width: 100%;">
                            <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
                            <button type="submit" class="btn btn-secondary btn-sm" style="width: 100%;">🔄 Sync Status</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Transactions list -->
        <div class="card" style="margin-bottom: 0;">
            <div class="card-title">Recent Transactions</div>
            
            <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 16px;">
                <?php if (empty($transactions)): ?>
                    <div class="text-muted" style="font-size: 12px; text-align: center; padding: 20px 0;">No PhonePe transactions yet.</div>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <div style="background-color: rgba(255,255,255,0.01); border: 1px solid var(--border-glow); padding: 12px; border-radius: var(--radius-sm); font-size: 12px;">
                            <div class="flex-between">
                                <strong style="color: var(--primary);">₹<?php echo number_format($tx['amount'], 2); ?></strong>
                                <span class="badge badge-<?php echo $tx['status'] === 'success' ? 'success' : ($tx['status'] === 'failed' ? 'danger' : ($tx['status'] === 'refunded' ? 'secondary' : 'warning')); ?>" style="font-size: 8px;">
                                    <?php echo $tx['status']; ?>
                                </span>
                            </div>
                            <div style="margin-top: 4px; color: var(--text-muted); font-size: 11px;">
                                ID: <code><?php echo htmlspecialchars(substr($tx['merchant_transaction_id'], -10)); ?></code>
                            </div>
                            <div class="flex-between" style="margin-top: 6px; align-items: center; gap: 8px;">
                                <?php if ($tx['status'] === 'success'): ?>
                                    <form action="<?php echo url('collections/' . $tx['id'] . '/refund'); ?>" method="POST" style="margin: 0;" data-confirm="Are you sure you want to refund this collection payment of ₹<?php echo number_format($tx['amount'], 2); ?> on PhonePe? Outstanding loan balance will be restored.">
                                        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" style="font-size: 9px; padding: 2px 6px; line-height: 1; min-height: auto;">
                                            Refund
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span></span>
                                <?php endif; ?>
                                <span class="text-muted" style="font-size: 10px;"><?php echo date('d M, H:i', strtotime($tx['created_at'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function markPaidManually(id) {
    const reason = prompt("Please enter the payment receipt reference or cash record comments:");
    if (reason === null) return; // User cancelled
    
    const cleanReason = reason.trim();
    if (cleanReason === "") {
        alert("Payment reference cannot be empty.");
        return;
    }
    
    // Create form elements
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `<?php echo url('collections/'); ?>${id}/mark-paid`;
    
    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '_csrf_token';
    csrfInput.value = '<?php echo $csrfToken; ?>';
    form.appendChild(csrfInput);

    const reasonInput = document.createElement('input');
    reasonInput.type = 'hidden';
    reasonInput.name = 'reason';
    reasonInput.value = cleanReason;
    form.appendChild(reasonInput);

    document.body.appendChild(form);
    form.submit();
}
</script>
