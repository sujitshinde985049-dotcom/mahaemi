<div class="card" style="max-width: 900px; margin: 0 auto;">
    <div class="card-glow"></div>
    <div class="card-title">Register New Credit Society / NBFC</div>

    <form action="<?php echo url('societies'); ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">

        <!-- Row 1: Basic Info -->
        <h3 style="font-size: 16px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 8px;">1. Institution Profile</h3>
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="name">Society/NBFC Name *</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="e.g. Priyadarshini Credit Society" value="<?php echo htmlspecialchars($data['name'] ?? ''); ?>" required>
                <?php if (isset($errors['name'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['name'][0]; ?></div><?php endif; ?>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="code">Unique Code * (alphanumeric, e.g. PCCS01)</label>
                <input type="text" id="code" name="code" class="form-control" placeholder="e.g. PCCS01" value="<?php echo htmlspecialchars($data['code'] ?? ''); ?>" required>
                <?php if (isset($errors['code'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['code'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="legal_name">Legal Name</label>
                <input type="text" id="legal_name" name="legal_name" class="form-control" placeholder="e.g. Priyadarshini Cooperative Society Ltd." value="<?php echo htmlspecialchars($data['legal_name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="registration_number">Registration / License Number</label>
                <input type="text" id="registration_number" name="registration_number" class="form-control" placeholder="e.g. MH/2021/CS/101" value="<?php echo htmlspecialchars($data['registration_number'] ?? ''); ?>">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="institution_type">Institution Type</label>
                <select id="institution_type" name="institution_type" class="form-control">
                    <option value="cooperative" <?php echo (isset($data['institution_type']) && $data['institution_type'] === 'cooperative') ? 'selected' : ''; ?>>Cooperative Society</option>
                    <option value="nbfc" <?php echo (isset($data['institution_type']) && $data['institution_type'] === 'nbfc') ? 'selected' : ''; ?>>NBFC</option>
                    <option value="mfi" <?php echo (isset($data['institution_type']) && $data['institution_type'] === 'mfi') ? 'selected' : ''; ?>>Microfinance Institution (MFI)</option>
                    <option value="other" <?php echo (isset($data['institution_type']) && $data['institution_type'] === 'other') ? 'selected' : ''; ?>>Other Financial Entity</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="phonepe_merchant_id">PhonePe Merchant ID (MID) *</label>
                <input type="text" id="phonepe_merchant_id" name="phonepe_merchant_id" class="form-control" placeholder="e.g. PRIYADARSHINI" value="<?php echo htmlspecialchars($data['phonepe_merchant_id'] ?? ''); ?>" required>
                <?php if (isset($errors['phonepe_merchant_id'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['phonepe_merchant_id'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <!-- Address Info -->
        <div class="form-group">
            <label class="form-label" for="address">Headquarters Address</label>
            <textarea id="address" name="address" class="form-control" rows="2" placeholder="Street name, landmark..."><?php echo htmlspecialchars($data['address'] ?? ''); ?></textarea>
        </div>

        <div class="grid-2" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="form-group">
                <label class="form-label" for="city">City</label>
                <input type="text" id="city" name="city" class="form-control" value="<?php echo htmlspecialchars($data['city'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="state">State</label>
                <input type="text" id="state" name="state" class="form-control" value="<?php echo htmlspecialchars($data['state'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="pincode">Pincode</label>
                <input type="text" id="pincode" name="pincode" class="form-control" value="<?php echo htmlspecialchars($data['pincode'] ?? ''); ?>">
            </div>
        </div>

        <!-- Contact details -->
        <h3 style="font-size: 16px; margin-top: 24px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 8px;">2. Contact Information</h3>
        <div class="grid-2" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="form-group">
                <label class="form-label" for="contact_person">Contact Person Name</label>
                <input type="text" id="contact_person" name="contact_person" class="form-control" value="<?php echo htmlspecialchars($data['contact_person'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="contact_phone">Contact Phone *</label>
                <input type="text" id="contact_phone" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($data['contact_phone'] ?? ''); ?>" required>
                <?php if (isset($errors['contact_phone'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['contact_phone'][0]; ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="contact_email">Contact Email *</label>
                <input type="email" id="contact_email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($data['contact_email'] ?? ''); ?>" required>
                <?php if (isset($errors['contact_email'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['contact_email'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <!-- Default Admin account details -->
        <h3 style="font-size: 16px; margin-top: 24px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 8px;">3. Default Administrator Account</h3>
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="admin_name">Admin Full Name *</label>
                <input type="text" id="admin_name" name="admin_name" class="form-control" placeholder="e.g. Ramesh Kumar" required>
                <?php if (isset($errors['name'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['name'][0]; ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="admin_phone">Admin Mobile Number * (10 digits)</label>
                <input type="text" id="admin_phone" name="admin_phone" class="form-control" placeholder="e.g. 9876543210" required>
                <?php if (isset($errors['phone'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['phone'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="admin_email">Admin Login Email *</label>
                <input type="email" id="admin_email" name="admin_email" class="form-control" placeholder="ramesh@society.com" required>
                <?php if (isset($errors['email'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['email'][0]; ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="admin_password">Admin Login Password * (min 6 chars)</label>
                <input type="password" id="admin_password" name="admin_password" class="form-control" placeholder="••••••••" required>
                <?php if (isset($errors['password'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['password'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="flex-between mt-20" style="justify-content: flex-end; gap: 16px;">
            <a href="<?php echo url('societies'); ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Create Institution</button>
        </div>
    </form>
</div>
