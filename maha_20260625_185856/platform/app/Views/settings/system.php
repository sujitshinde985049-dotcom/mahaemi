<!-- System/Institution Settings -->
<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-glow"></div>
    
    <?php if ($auth['role'] === 'super_admin'): ?>
        <div class="card-title">Super Admin Global settings</div>
        
        <form action="<?php echo url('settings'); ?>" method="POST">
            <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
            
            <?php foreach ($settings as $set): ?>
                <div class="form-group">
                    <label class="form-label" for="set_<?php echo $set['setting_key']; ?>">
                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $set['setting_key']))); ?>
                    </label>
                    <input type="text" id="set_<?php echo $set['setting_key']; ?>" name="settings[<?php echo $set['setting_key']; ?>]" class="form-control" value="<?php echo htmlspecialchars($set['setting_value']); ?>">
                    <span style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($set['description'] ?: ''); ?></span>
                </div>
            <?php endforeach; ?>

            <div class="text-right mt-20">
                <button type="submit" class="btn btn-primary">Save Global settings</button>
            </div>
        </form>
    <?php else: ?>
        <div class="card-title">Institution Settings - <?php echo htmlspecialchars($society['name']); ?></div>
        
        <form action="<?php echo url('settings'); ?>" method="POST">
            <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
            
            <div class="form-group">
                <label class="form-label" for="phonepe_merchant_id">Operational Merchant ID (MID) *</label>
                <input type="text" id="phonepe_merchant_id" name="phonepe_merchant_id" class="form-control" value="<?php echo htmlspecialchars($society['phonepe_merchant_id'] ?? ''); ?>" required>
                <span style="font-size: 11px; color: var(--text-muted);">End merchant identifier supplied by PhonePe during onboarding</span>
                <?php if (isset($errors['phonepe_merchant_id'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['phonepe_merchant_id'][0]; ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="phonepe_callback_url">Custom callback URL Override</label>
                <input type="url" id="phonepe_callback_url" name="phonepe_callback_url" class="form-control" value="<?php echo htmlspecialchars($society['phonepe_callback_url'] ?? ''); ?>" placeholder="https://api.mahacred.com/webhook/phonepe">
                <span style="font-size: 11px; color: var(--text-muted);">Defaults to system-wide webhook callback if left blank</span>
                <?php if (isset($errors['phonepe_callback_url'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['phonepe_callback_url'][0]; ?></div><?php endif; ?>
            </div>

            <div class="text-right mt-20">
                <button type="submit" class="btn btn-primary">Save operational parameters</button>
            </div>
        </form>
    <?php endif; ?>
</div>
