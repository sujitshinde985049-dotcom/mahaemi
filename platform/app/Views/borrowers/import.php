<!-- Bulk Import Borrowers -->
<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-glow"></div>
    <div class="card-title">Bulk Import Borrowers (CSV)</div>

    <div style="background-color: rgba(255,255,255,0.01); border: 1px solid var(--border-glow); padding: 18px; border-radius: var(--radius-sm); margin-bottom: 24px;">
        <h3 style="font-size: 14px; margin-bottom: 8px; color: var(--primary); text-transform: uppercase;">Spreadsheet Template Instructions</h3>
        <p style="font-size: 13px; color: var(--text-secondary); line-height: 1.5; margin-bottom: 12px;">
            To import borrower records in bulk, upload a comma-separated value (CSV) file. Ensure the column headers exactly match the specifications below:
        </p>
        
        <table class="table" style="font-size: 12px; margin-bottom: 16px;">
            <thead>
                <tr>
                    <th style="padding: 8px;">Column Header</th>
                    <th style="padding: 8px;">Required</th>
                    <th style="padding: 8px;">Description / Format</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding: 8px;"><code>full_name</code></td>
                    <td style="padding: 8px; color: var(--danger);">Yes</td>
                    <td style="padding: 8px;">Full name of the borrower (min 3 characters)</td>
                </tr>
                <tr>
                    <td style="padding: 8px;"><code>mobile_number</code></td>
                    <td style="padding: 8px; color: var(--danger);">Yes</td>
                    <td style="padding: 8px;">10-digit primary mobile number (starts with 6-9)</td>
                </tr>
                <tr>
                    <td style="padding: 8px;"><code>customer_reference_no</code></td>
                    <td style="padding: 8px; color: var(--text-muted);">No</td>
                    <td style="padding: 8px;">Unique member ID or internal society account reference</td>
                </tr>
                <tr>
                    <td style="padding: 8px;"><code>email</code></td>
                    <td style="padding: 8px; color: var(--text-muted);">No</td>
                    <td style="padding: 8px;">Valid email format</td>
                </tr>
                <tr>
                    <td style="padding: 8px;"><code>alternate_mobile</code></td>
                    <td style="padding: 8px; color: var(--text-muted);">No</td>
                    <td style="padding: 8px;">10-digit alternate mobile number</td>
                </tr>
                <tr>
                    <td style="padding: 8px;"><code>id_proof_type</code></td>
                    <td style="padding: 8px; color: var(--text-muted);">No</td>
                    <td style="padding: 8px;"><code>aadhaar</code> | <code>pan</code> | <code>voter_id</code> | <code>driving_license</code> | <code>passport</code></td>
                </tr>
                <tr>
                    <td style="padding: 8px;"><code>id_proof_last4</code></td>
                    <td style="padding: 8px; color: var(--text-muted);">No</td>
                    <td style="padding: 8px;">Exactly 4 digits</td>
                </tr>
                <tr>
                    <td style="padding: 8px;"><code>pincode</code></td>
                    <td style="padding: 8px; color: var(--text-muted);">No</td>
                    <td style="padding: 8px;">Exactly 6 digits</td>
                </tr>
            </tbody>
        </table>

        <!-- Javascript CSV template generator -->
        <button id="btnDownloadTemplate" class="btn btn-secondary btn-sm" style="font-size: 11px;">
            📥 Download Sample CSV Template
        </button>
    </div>

    <form action="<?php echo url('borrowers/import'); ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">

        <div class="form-group">
            <label class="form-label" for="import_file">Select CSV Spreadsheet File *</label>
            <input type="file" id="import_file" name="import_file" class="form-control" accept=".csv" required style="padding: 10px;">
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="flex-direction: column; align-items: flex-start; gap: 8px; max-height: 200px; overflow-y: auto;">
                <strong>⚠️ Verification errors in spreadsheet:</strong>
                <ul style="margin-left: 20px; font-size: 12px; line-height: 1.5;">
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="flex-between mt-20" style="justify-content: flex-end; gap: 16px;">
            <a href="<?php echo url('borrowers'); ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Process Import</button>
        </div>
    </form>
</div>

<script>
document.getElementById('btnDownloadTemplate').addEventListener('click', (e) => {
    e.preventDefault();
    const csvContent = "data:text/csv;charset=utf-8," 
        + "full_name,mobile_number,customer_reference_no,email,alternate_mobile,id_proof_type,id_proof_last4,address,city,state,pincode,notes\n"
        + "Ramesh Kumar,9876543210,MEM-2024-001,ramesh@gmail.com,,aadhaar,1234,Flat 102 Green Heights,Mumbai,Maharashtra,400001,Regular pigmy customer\n"
        + "Savita Patil,9876543212,MEM-2024-002,savita@yahoo.com,9876543213,pan,8877,Sector 4 Nerul,Navi Mumbai,Maharashtra,400706,Joint account holder";
        
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "mahacred_borrowers_template.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
});
</script>
