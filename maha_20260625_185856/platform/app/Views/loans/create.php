<div class="card" style="max-width: 900px; margin: 0 auto;">
    <div class="card-glow"></div>
    <div class="card-title">Initiate New Loan Account & EMI Schedule</div>

    <form action="<?php echo url('loans'); ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">

        <!-- Step 1: Select borrower -->
        <h3 style="font-size: 15px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 8px; text-transform: uppercase;">1. Select Borrower</h3>
        <div class="form-group">
            <label class="form-label" for="borrower_id">Borrower Name *</label>
            <select id="borrower_id" name="borrower_id" class="form-control" required <?php echo $selected_borrower_id ? 'style="pointer-events: none; opacity: 0.8;"' : ''; ?>>
                <option value="">-- Choose Borrower Profile --</option>
                <?php foreach ($borrowers as $b): ?>
                    <option value="<?php echo $b['id']; ?>" <?php echo ((int)$selected_borrower_id === (int)$b['id'] || (int)($data['borrower_id'] ?? 0) === (int)$b['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($b['full_name']); ?> (📞 <?php echo htmlspecialchars($b['mobile_number']); ?><?php echo $b['customer_reference_no'] ? ' | ID: '.$b['customer_reference_no'] : ''; ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($selected_borrower_id): ?>
                <!-- Pass value if dropdown is disabled -->
                <input type="hidden" name="borrower_id" value="<?php echo $selected_borrower_id; ?>">
            <?php endif; ?>
            <?php if (isset($errors['borrower_id'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['borrower_id'][0]; ?></div><?php endif; ?>
        </div>

        <!-- Step 2: Loan parameters -->
        <h3 style="font-size: 15px; margin-top: 24px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 8px; text-transform: uppercase;">2. Loan Account Details</h3>
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="loan_account_number">Loan Account Number / ID * (Unique)</label>
                <input type="text" id="loan_account_number" name="loan_account_number" class="form-control" placeholder="e.g. LN-502849" value="<?php echo htmlspecialchars($data['loan_account_number'] ?? ''); ?>" required>
                <?php if (isset($errors['loan_account_number'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['loan_account_number'][0]; ?></div><?php endif; ?>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="loan_type">Loan Class / Type</label>
                <select id="loan_type" name="loan_type" class="form-control">
                    <option value="term_loan">Term Loan</option>
                    <option value="gold_loan">Gold Loan</option>
                    <option value="personal_loan">Personal Loan</option>
                    <option value="pigmy">Pigmy Collection Loan</option>
                    <option value="group_loan">Group / SHG Loan</option>
                    <option value="other">Other Financed Credit</option>
                </select>
            </div>
        </div>

        <div class="grid-2" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="form-group">
                <label class="form-label" for="principal_amount">Principal Financed Amount * (INR)</label>
                <input type="number" step="0.01" id="principal_amount" name="principal_amount" class="form-control" placeholder="500000.00" value="<?php echo htmlspecialchars($data['principal_amount'] ?? ''); ?>" required>
                <?php if (isset($errors['principal_amount'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['principal_amount'][0]; ?></div><?php endif; ?>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="interest_rate">Annual Interest Rate (%)</label>
                <input type="number" step="0.01" id="interest_rate" name="interest_rate" class="form-control" placeholder="12.50" value="<?php echo htmlspecialchars($data['interest_rate'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="emi_amount">Fixed Installment EMI * (INR)</label>
                <input type="number" step="0.01" id="emi_amount" name="emi_amount" class="form-control" placeholder="12500.00" value="<?php echo htmlspecialchars($data['emi_amount'] ?? ''); ?>" required>
                <?php if (isset($errors['emi_amount'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['emi_amount'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <!-- Step 3: Installment triggers -->
        <h3 style="font-size: 15px; margin-top: 24px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 8px; text-transform: uppercase;">3. EMI & Collection Triggers</h3>
        <div class="grid-2" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="form-group">
                <label class="form-label" for="frequency">Collection Frequency *</label>
                <select id="frequency" name="frequency" class="form-control">
                    <option value="monthly" <?php echo (isset($data['frequency']) && $data['frequency'] === 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                    <option value="weekly" <?php echo (isset($data['frequency']) && $data['frequency'] === 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                    <option value="daily" <?php echo (isset($data['frequency']) && $data['frequency'] === 'daily') ? 'selected' : ''; ?>>Daily</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="due_day">Monthly Due Day (1-28) *</label>
                <input type="number" min="1" max="28" id="due_day" name="due_day" class="form-control" placeholder="5" value="<?php echo htmlspecialchars($data['due_day'] ?? '5'); ?>">
                <span style="font-size: 11px; color: var(--text-muted);">Required for monthly collections only</span>
                <?php if (isset($errors['due_day'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['due_day'][0]; ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="total_installments">Total Installments *</label>
                <input type="number" min="1" id="total_installments" name="total_installments" class="form-control" placeholder="12" value="<?php echo htmlspecialchars($data['total_installments'] ?? ''); ?>" required>
                <?php if (isset($errors['total_installments'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['total_installments'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="start_date">First Installment Start Date *</label>
                <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($data['start_date'] ?? date('Y-m-d')); ?>" required>
                <?php if (isset($errors['start_date'])): ?><div style="color: var(--danger); font-size: 12px; margin-top: 4px;"><?php echo $errors['start_date'][0]; ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="remarks">General Loan Remarks</label>
            <textarea id="remarks" name="remarks" class="form-control" rows="2" placeholder="Guarantors, security documents, pigmy cards details..."><?php echo htmlspecialchars($data['remarks'] ?? ''); ?></textarea>
        </div>

        <div class="flex-between mt-20" style="justify-content: flex-end; gap: 16px;">
            <a href="<?php echo $selected_borrower_id ? url('borrowers/'.$selected_borrower_id) : url('loans'); ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save and Generate Schedule</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const frequencySelect = document.getElementById('frequency');
    const dueDayInput = document.getElementById('due_day');

    function toggleDueDay() {
        if (frequencySelect.value === 'monthly') {
            dueDayInput.disabled = false;
            dueDayInput.required = true;
            dueDayInput.style.opacity = '1';
        } else {
            dueDayInput.disabled = true;
            dueDayInput.required = false;
            dueDayInput.style.opacity = '0.5';
        }
    }

    frequencySelect.addEventListener('change', toggleDueDay);
    toggleDueDay(); // trigger initial load
});
</script>
