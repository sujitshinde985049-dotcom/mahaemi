<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? htmlspecialchars($title) : 'Mahacred Auth'; ?></title>
    <link rel="stylesheet" href="<?php echo url('assets/css/app.css'); ?>">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">M</div>
            <h1 class="auth-title">Mahacred</h1>
            <p class="auth-subtitle">Loan EMI Collection Intermediary Platform</p>
        </div>

        <!-- Render flash alerts inside card -->
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success">
                <i data-lucide="check-circle-2"></i> <div><?php echo htmlspecialchars($flashSuccess); ?></div>
            </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
            <div class="alert alert-error">
                <i data-lucide="alert-octagon"></i> <div><?php echo htmlspecialchars($flashError); ?></div>
            </div>
        <?php endif; ?>

        <?php if ($flashInfo): ?>
            <div class="alert" style="background-color: var(--info-bg); color: var(--info); border: 1px solid rgba(0, 113, 143, 0.2);">
                <i data-lucide="info"></i> <div><?php echo htmlspecialchars($flashInfo); ?></div>
            </div>
        <?php endif; ?>

        <!-- Render specific login view content -->
        <?php echo $content; ?>
        
    </div>
</div>

<script src="<?php echo url('assets/js/app.js'); ?>"></script>
<script>
    lucide.createIcons();
</script>
</body>
</html>
