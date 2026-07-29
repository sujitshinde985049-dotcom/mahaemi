<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-glow"></div>
    <div class="card-title">Add Single Borrower Record</div>

    <form action="<?php echo url('borrowers'); ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">

        <!-- Row 1 -->
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="full_name">Borrower Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" placeholder="Ramesh Kumar" value="<?php echo htmlspecialchars($data['full_name'] ?? ''); ?>" required>
                <?php if (isset($errors['full_name'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['full_name'][0]; ?></div><?php endif; ?>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="customer_reference_no">Customer Reference No. / Member ID</label>
                <input type="text" id="customer_reference_no" name="customer_reference_no" class="form-control" placeholder="e.g. MEM-2024-502" value="<?php echo htmlspecialchars($data['customer_reference_no'] ?? ''); ?>">
                <?php if (isset($errors['customer_reference_no'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['customer_reference_no'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="mobile_number">Mobile Number * (10 digits)</label>
                <input type="text" id="mobile_number" name="mobile_number" class="form-control" placeholder="9876543210" value="<?php echo htmlspecialchars($data['mobile_number'] ?? ''); ?>" required>
                <?php if (isset($errors['mobile_number'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['mobile_number'][0]; ?></div><?php endif; ?>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="alternate_mobile">Alternate Mobile</label>
                <input type="text" id="alternate_mobile" name="alternate_mobile" class="form-control" placeholder="9876543211" value="<?php echo htmlspecialchars($data['alternate_mobile'] ?? ''); ?>">
                <?php if (isset($errors['alternate_mobile'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['alternate_mobile'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="ramesh@gmail.com" value="<?php echo htmlspecialchars($data['email'] ?? ''); ?>">
                <?php if (isset($errors['email'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['email'][0]; ?></div><?php endif; ?>
            </div>

            <div class="grid-2" style="gap: 12px; margin-bottom: 0;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="id_proof_type">ID Proof Type</label>
                    <select id="id_proof_type" name="id_proof_type" class="form-control">
                        <option value="">-- Select --</option>
                        <option value="aadhaar" <?php echo (isset($data['id_proof_type']) && $data['id_proof_type'] === 'aadhaar') ? 'selected' : ''; ?>>Aadhaar</option>
                        <option value="pan" <?php echo (isset($data['id_proof_type']) && $data['id_proof_type'] === 'pan') ? 'selected' : ''; ?>>PAN Card</option>
                        <option value="voter_id" <?php echo (isset($data['id_proof_type']) && $data['id_proof_type'] === 'voter_id') ? 'selected' : ''; ?>>Voter ID</option>
                        <option value="driving_license" <?php echo (isset($data['id_proof_type']) && $data['id_proof_type'] === 'driving_license') ? 'selected' : ''; ?>>Driving License</option>
                        <option value="passport" <?php echo (isset($data['id_proof_type']) && $data['id_proof_type'] === 'passport') ? 'selected' : ''; ?>>Passport</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="id_proof_last4">Last 4 Digits</label>
                    <input type="text" id="id_proof_last4" name="id_proof_last4" class="form-control" placeholder="1234" value="<?php echo htmlspecialchars($data['id_proof_last4'] ?? ''); ?>">
                    <?php if (isset($errors['id_proof_last4'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['id_proof_last4'][0]; ?></div><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-group" style="margin-top: 20px;">
            <label class="form-label" for="address">Permanent Address</label>
            <textarea id="address" name="address" class="form-control" rows="2" placeholder="House/Flat number, road..."><?php echo htmlspecialchars($data['address'] ?? ''); ?></textarea>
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
                <label class="form-label" for="pincode">Pincode (6 digits)</label>
                <input type="text" id="pincode" name="pincode" class="form-control" value="<?php echo htmlspecialchars($data['pincode'] ?? ''); ?>">
                <?php if (isset($errors['pincode'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['pincode'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="notes">General Remarks / Notes</label>
            <textarea id="notes" name="notes" class="form-control" rows="2" placeholder="Any additional member profile details..."><?php echo htmlspecialchars($data['notes'] ?? ''); ?></textarea>
        </div>

        <div class="flex-between mt-20" style="justify-content: flex-end; gap: 16px;">
            <a href="<?php echo url('borrowers'); ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Create Borrower</button>
        </div>
    </form>
</div>
