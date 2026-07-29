<!-- Admin Profile Settings -->
<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-glow"></div>
    <div class="card-title">Manage My Profile & Password</div>

    <form action="<?php echo url('settings/profile'); ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">

        <div class="form-group">
            <label class="form-label" for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
            <?php if (isset($errors['full_name'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['full_name'][0]; ?></div><?php endif; ?>
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Login Email Address *</label>
            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
            <?php if (isset($errors['email'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['email'][0]; ?></div><?php endif; ?>
        </div>

        <div class="form-group">
            <label class="form-label" for="mobile">Mobile Number *</label>
            <input type="text" id="mobile" name="mobile" class="form-control" value="<?php echo htmlspecialchars($admin['mobile']); ?>" required>
            <?php if (isset($errors['mobile'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['mobile'][0]; ?></div><?php endif; ?>
        </div>

        <h3 style="font-size: 15px; margin-top: 32px; border-bottom: 1px solid var(--border); padding-bottom: 8px; margin-bottom: 20px; color: var(--primary); text-transform: uppercase;">Update Login Password</h3>
        
        <div style="background-color: rgba(255,255,255,0.01); border: 1px solid var(--border-glow); padding: 12px; border-radius: var(--radius-sm); font-size: 12px; color: var(--text-muted); margin-bottom: 16px;">
            Leave the fields below empty if you do not wish to change your password.
        </div>

        <div class="form-group">
            <label class="form-label" for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" class="form-control" placeholder="••••••••">
            <?php if (isset($errors['current_password'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['current_password'][0]; ?></div><?php endif; ?>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" class="form-control" placeholder="••••••••">
                <?php if (isset($errors['new_password'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['new_password'][0]; ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="••••••••">
                <?php if (isset($errors['confirm_password'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['confirm_password'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="text-right mt-20">
            <button type="submit" class="btn btn-primary">Save Profile changes</button>
        </div>
    </form>
</div>
