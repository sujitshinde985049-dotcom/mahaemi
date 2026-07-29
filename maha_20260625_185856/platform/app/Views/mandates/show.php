<!-- Mandate Details Workspace -->
<div class="grid-2" style="grid-template-columns: 1.5fr 1fr; align-items: start; gap: 24px;">
    
    <!-- Mandate parameters details -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        <div class="card">
            <div class="card-glow"></div>
            <div class="card-title">
                <span>AutoPay Mandate Profile</span>
                <div>
                    <a href="<?php echo url('loans/' . $loan['id']); ?>" class="btn btn-secondary btn-sm">Go to Loan Account</a>
                    <a href="<?php echo url('mandates'); ?>" class="btn btn-secondary btn-sm">Back</a>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px; border-bottom: 1px solid var(--border); padding-bottom: 20px;">
                <div>
                    <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Merchant Subscription ID</span>
                    <div style="font-size: 15px; font-weight: 600; margin-top: 2px;"><code><?php echo htmlspecialchars($mandate['merchant_subscription_id']); ?></code></div>
                </div>
                
                <div>
                    <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">PhonePe Subscription ID</span>
                    <div style="font-size: 15px; font-weight: 600; margin-top: 2px;"><code><?php echo htmlspecialchars($mandate['phonepe_subscription_id'] ?: 'N/A (Pending Activation)'); ?></code></div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-top: 20px; border-bottom: 1px solid var(--border); padding-bottom: 20px;">
                <div>
                    <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Borrower Name</span>
                    <div style="font-size: 14px; font-weight: 600; margin-top: 2px;"><?php echo htmlspecialchars($borrower['full_name']); ?></div>
                    <span class="text-muted" style="font-size: 11px;">📞 <?php echo htmlspecialchars($borrower['mobile_number']); ?></span>
                </div>
                
                <div>
                    <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Loan Account Link</span>
                    <div style="font-size: 14px; font-weight: 600; margin-top: 2px;">
                        <a href="<?php echo url('loans/' . $loan['id']); ?>" style="color: var(--primary); text-decoration: none;"><code><?php echo htmlspecialchars($loan['loan_account_number']); ?></code></a>
                    </div>
                </div>

                <div>
                    <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Max Debit limit</span>
                    <div style="font-size: 16px; font-weight: 700; margin-top: 2px;">₹<?php echo number_format($mandate['max_amount'], 2); ?></div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 20px; font-size: 13px;">
                <div>
                    <span class="text-muted">Start Date:</span><br>
                    <strong><?php echo date('d M Y', strtotime($mandate['valid_from'])); ?></strong>
                </div>
                <div>
                    <span class="text-muted">Expiry Date:</span><br>
                    <strong><?php echo date('d M Y', strtotime($mandate['valid_upto'])); ?></strong>
                </div>
                <div>
                    <span class="text-muted">Frequency:</span><br>
                    <strong style="text-transform: uppercase;"><?php echo $mandate['frequency']; ?></strong>
                </div>
                <div>
                    <span class="text-muted">Debits count:</span><br>
                    <strong><?php echo $mandate['recurring_count'] ?: 'Unlimited'; ?></strong>
                </div>
            </div>

            <?php if ($mandate['failure_reason']): ?>
                <div style="margin-top: 20px; padding: 12px; background-color: var(--danger-bg); border: 1px solid rgba(239,68,68,0.1); border-radius: var(--radius-sm); font-size: 13px; color: var(--danger);">
                    <strong>PhonePe operational failure reason:</strong> <?php echo htmlspecialchars($mandate['failure_reason']); ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Mandates Callback Log Events -->
        <div class="card">
            <div class="card-title">Mandate Lifecycle History</div>
            <div class="table-responsive">
                <table class="table" style="font-size: 13px;">
                    <thead>
                        <tr>
                            <th>Action / Transition</th>
                            <th>Old Status</th>
                            <th>New Status</th>
                            <th>Source</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($events)): ?>
                            <tr>
                                <td colspan="5" class="text-muted" style="text-align: center;">No status events recorded.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($events as $ev): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars(str_replace('_', ' ', $ev['event_type'])); ?></strong></td>
                                    <td><span class="text-muted" style="font-size: 12px;"><?php echo $ev['old_status'] ?: 'N/A'; ?></span></td>
                                    <td><strong><?php echo $ev['new_status']; ?></strong></td>
                                    <td><span class="badge" style="background-color: rgba(255,255,255,0.03); border: 1px solid var(--border-glow); font-size: 10px;"><?php echo $ev['source']; ?></span></td>
                                    <td class="text-muted"><?php echo date('d M Y, H:i', strtotime($ev['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Operational checkout links, QR approval, Cancellations -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        
        <!-- Operations and Sync Card -->
        <div class="card" style="margin-bottom: 0;">
            <div class="card-title">Operational Controls</div>
            
            <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 10px;">
                <div class="flex-between">
                    <span class="text-muted">Mandate State:</span>
                    <?php 
                        $badgeClass = 'secondary';
                        if ($mandate['status'] === 'ACTIVE') $badgeClass = 'success';
                        elseif (in_array($mandate['status'], ['FAILED', 'DECLINED', 'REVOKED', 'CANCELLED'])) $badgeClass = 'danger';
                        elseif (in_array($mandate['status'], ['CREATED', 'PENDING'])) $badgeClass = 'warning';
                    ?>
                    <span class="badge badge-<?php echo $badgeClass; ?>" style="font-size: 12px; padding: 4px 10px;">
                        <?php echo $mandate['status']; ?>
                    </span>
                </div>

                <form action="<?php echo url('mandates/' . $mandate['id'] . '/refresh-status'); ?>" method="POST" style="margin: 0; width: 100%;">
                    <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
                    <button type="submit" class="btn btn-secondary" style="width: 100%;">🔄 Poll PhonePe Status</button>
                </form>

                <?php if ($mandate['status'] === 'ACTIVE'): ?>
                    <form action="<?php echo url('mandates/' . $mandate['id'] . '/cancel'); ?>" method="POST" style="margin: 0; width: 100%;" data-confirm="Are you sure you want to cancel this AutoPay mandate on PhonePe? Debt collections will stop immediately.">
                        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
                        <button type="submit" class="btn btn-danger" style="width: 100%;">🚫 Revoke / Cancel Mandate</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mandate Approval Checkout URL (CREATED / PENDING) -->
        <?php if (in_array($mandate['status'], ['CREATED', 'PENDING']) && $mandate['checkout_url']): ?>
            <div class="card" style="margin-bottom: 0; border: 1px solid var(--border-accent); text-align: center;">
                <div class="card-title" style="justify-content: center;">Borrower Approval Checkout</div>
                
                <!-- QR Code API Call -->
                <div style="margin: 20px 0;">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&color=124-58-237&data=<?php echo urlencode($mandate['checkout_url']); ?>" alt="Mandate Approval QR" style="border: 6px solid white; border-radius: var(--radius-sm); box-shadow: var(--shadow-main); width: 200px; height: 200px;">
                    <p style="font-size: 11px; color: var(--text-muted); margin-top: 8px;">Scan QR code with mobile to complete mandate approval</p>
                </div>

                <div style="border-top: 1px solid var(--border); padding-top: 16px;">
                    <a href="<?php echo htmlspecialchars($mandate['checkout_url']); ?>" target="_blank" class="btn btn-primary btn-sm" style="width: 100%; margin-bottom: 8px;">
                        🔗 Open PhonePe Checkout Link
                    </a>
                    
                    <button class="btn btn-secondary btn-sm btn-copy" data-copy="<?php echo htmlspecialchars($mandate['checkout_url']); ?>" style="width: 100%;">
                        📋 Copy Shareable Link
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
