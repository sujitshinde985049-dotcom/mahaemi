<!-- Society Details (Super Admin only) -->
<div class="grid-2" style="grid-template-columns: 2fr 1fr; align-items: start;">
    
    <!-- Institution Core Profile Details -->
    <div class="card">
        <div class="card-glow"></div>
        <div class="card-title">
            <span>Cooperative Institution Details</span>
            <div>
                <a href="<?php echo url('societies/' . $society['id'] . '/edit'); ?>" class="btn btn-secondary btn-sm">Edit</a>
                <a href="<?php echo url('societies'); ?>" class="btn btn-secondary btn-sm">Back</a>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px;">
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted);">Name</span>
                <div style="font-size: 16px; font-weight: 600; margin-top: 4px;"><?php echo htmlspecialchars($society['name']); ?></div>
            </div>
            
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted);">Short Code</span>
                <div style="font-size: 16px; font-weight: 600; margin-top: 4px;"><code><?php echo htmlspecialchars($society['code']); ?></code></div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 20px;">
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted);">Legal Name</span>
                <div style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;"><?php echo htmlspecialchars($society['legal_name'] ?: 'N/A'); ?></div>
            </div>
            
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted);">Reg License Number</span>
                <div style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;"><?php echo htmlspecialchars($society['registration_number'] ?: 'N/A'); ?></div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 20px;">
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted);">Institution Type</span>
                <div style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;"><?php echo ucfirst($society['institution_type']); ?></div>
            </div>
            
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted);">Headquarters Address</span>
                <div style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">
                    <?php echo htmlspecialchars($society['address'] ?: 'N/A'); ?><br>
                    <?php echo htmlspecialchars(($society['city'] ? $society['city'] . ', ' : '') . ($society['state'] ? $society['state'] . ' ' : '') . ($society['pincode'] ?: '')); ?>
                </div>
            </div>
        </div>

        <!-- PhonePe merchant configurations -->
        <h3 style="font-size: 14px; color: var(--primary); margin-top: 32px; border-bottom: 1px solid var(--border); padding-bottom: 8px; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 0.5px;">PhonePe AutoPay Merchant Parameters</h3>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted);">Operational Merchant ID (MID)</span>
                <div style="font-size: 14px; font-weight: 600; margin-top: 4px; color: var(--primary);">
                    <?php if ($society['phonepe_merchant_id']): ?>
                        <code><?php echo htmlspecialchars($society['phonepe_merchant_id']); ?></code>
                    <?php else: ?>
                        <span style="color: var(--danger);">⚠️ Not Configured</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted);">Custom Callback URL Override</span>
                <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px; word-break: break-all;">
                    <?php echo htmlspecialchars($society['phonepe_callback_url'] ?: 'System Default (using Mahacred Webhook handler)'); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Status and Administrators list -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        <!-- Status Card -->
        <div class="card" style="margin-bottom: 0;">
            <div class="card-title">Operational Status</div>
            <div class="flex-between mt-16">
                <span class="badge badge-<?php echo $society['status'] === 'active' ? 'success' : 'danger'; ?>" style="font-size: 13px; padding: 6px 14px;">
                    <?php echo strtoupper($society['status']); ?>
                </span>
                <span style="font-size: 11px; color: var(--text-muted);">
                    Activated: <?php echo $society['activated_at'] ? date('d M Y', strtotime($society['activated_at'])) : 'N/A'; ?>
                </span>
            </div>
        </div>

        <!-- Admins list -->
        <div class="card" style="margin-bottom: 0;">
            <div class="card-title">Society Administrators</div>
            
            <div style="display: flex; flex-direction: column; gap: 16px; margin-top: 16px;">
                <?php if (empty($admins)): ?>
                    <div class="text-muted" style="font-size: 13px;">No administrator accounts registered.</div>
                <?php else: ?>
                    <?php foreach ($admins as $adm): ?>
                        <div style="background-color: rgba(255,255,255,0.01); border: 1px solid var(--border-glow); padding: 12px; border-radius: var(--radius-sm);">
                            <div class="flex-between">
                                <strong style="font-size: 13px;"><?php echo htmlspecialchars($adm['full_name']); ?></strong>
                                <span class="badge" style="background-color: rgba(255,255,255,0.05); font-size: 9px;"><?php echo $adm['is_active'] ? 'ACTIVE' : 'LOCKED'; ?></span>
                            </div>
                            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;"><?php echo htmlspecialchars($adm['email']); ?></div>
                            <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">📞 <?php echo htmlspecialchars($adm['mobile']); ?></div>
                            <div style="font-size: 10px; color: var(--text-muted); margin-top: 6px; text-align: right;">Last login: <?php echo $adm['last_login_at'] ? date('d M H:i', strtotime($adm['last_login_at'])) : 'Never'; ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
