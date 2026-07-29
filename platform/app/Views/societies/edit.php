<div class="card" style="max-width: 900px; margin: 0 auto;">
    <div class="card-glow"></div>
    <div class="card-title">Edit Institution Config: <?php echo htmlspecialchars($society['name']); ?></div>

    <form action="<?php echo url('societies/' . $society['id']); ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">

        <!-- Row 1: Basic Info -->
        <h3 style="font-size: 16px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 8px;">1. Institution Profile</h3>
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="name">Society/NBFC Name *</label>
                <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($society['name']); ?>" required>
                <?php if (isset($errors['name'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['name'][0]; ?></div><?php endif; ?>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="code">Unique Code (Immutable)</label>
                <input type="text" id="code" class="form-control" value="<?php echo htmlspecialchars($society['code']); ?>" disabled style="opacity: 0.5;">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="legal_name">Legal Name</label>
                <input type="text" id="legal_name" name="legal_name" class="form-control" value="<?php echo htmlspecialchars($society['legal_name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="registration_number">Registration / License Number</label>
                <input type="text" id="registration_number" name="registration_number" class="form-control" value="<?php echo htmlspecialchars($society['registration_number'] ?? ''); ?>">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="institution_type">Institution Type</label>
                <select id="institution_type" name="institution_type" class="form-control">
                    <option value="cooperative" <?php echo $society['institution_type'] === 'cooperative' ? 'selected' : ''; ?>>Cooperative Society</option>
                    <option value="nbfc" <?php echo $society['institution_type'] === 'nbfc' ? 'selected' : ''; ?>>NBFC</option>
                    <option value="mfi" <?php echo $society['institution_type'] === 'mfi' ? 'selected' : ''; ?>>Microfinance Institution (MFI)</option>
                    <option value="other" <?php echo $society['institution_type'] === 'other' ? 'selected' : ''; ?>>Other Financial Entity</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="phonepe_merchant_id">PhonePe Merchant ID (MID) *</label>
                <input type="text" id="phonepe_merchant_id" name="phonepe_merchant_id" class="form-control" value="<?php echo htmlspecialchars($society['phonepe_merchant_id']); ?>" required>
                <?php if (isset($errors['phonepe_merchant_id'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['phonepe_merchant_id'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <!-- Address Info -->
        <div class="form-group">
            <label class="form-label" for="address">Headquarters Address</label>
            <textarea id="address" name="address" class="form-control" rows="2"><?php echo htmlspecialchars($society['address'] ?? ''); ?></textarea>
        </div>

        <div class="grid-2" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="form-group">
                <label class="form-label" for="city">City</label>
                <input type="text" id="city" name="city" class="form-control" value="<?php echo htmlspecialchars($society['city'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="state">State</label>
                <input type="text" id="state" name="state" class="form-control" value="<?php echo htmlspecialchars($society['state'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="pincode">Pincode</label>
                <input type="text" id="pincode" name="pincode" class="form-control" value="<?php echo htmlspecialchars($society['pincode'] ?? ''); ?>">
            </div>
        </div>

        <!-- Contact details -->
        <h3 style="font-size: 16px; margin-top: 24px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 8px;">2. Contact Information</h3>
        <div class="grid-2" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="form-group">
                <label class="form-label" for="contact_person">Contact Person Name</label>
                <input type="text" id="contact_person" name="contact_person" class="form-control" value="<?php echo htmlspecialchars($society['contact_person'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="contact_phone">Contact Phone *</label>
                <input type="text" id="contact_phone" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($society['contact_phone'] ?? ''); ?>" required>
                <?php if (isset($errors['contact_phone'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['contact_phone'][0]; ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="contact_email">Contact Email *</label>
                <input type="email" id="contact_email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($society['contact_email'] ?? ''); ?>" required>
                <?php if (isset($errors['contact_email'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['contact_email'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="flex-between mt-20" style="justify-content: flex-end; gap: 16px;">
            <a href="<?php echo url('societies/' . $society['id']); ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
</div>
