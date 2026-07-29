<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? htmlspecialchars($title) : 'Mahacred Platform'; ?></title>
    <link rel="stylesheet" href="<?php echo url('assets/css/app.css'); ?>">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="app-container">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="brand-section">
            <div class="brand-logo">M</div>
            <div class="brand-name">Mahacred</div>
        </div>

        <nav class="menu-section">
            <a href="<?php echo url('dashboard'); ?>" class="menu-item <?php echo ($currentUrl === 'dashboard' || $currentUrl === '') ? 'active' : ''; ?>">
                <span class="menu-icon"><i data-lucide="layout-dashboard"></i></span> Dashboard
            </a>

            <?php if ($auth['role'] === 'super_admin'): ?>
                <!-- Super Admin Menu -->
                <a href="<?php echo url('societies'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'societies')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="building-2"></i></span> Societies
                </a>
                <a href="<?php echo url('logs/audit'); ?>" class="menu-item <?php echo ($currentUrl === 'logs/audit') ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="file-spreadsheet"></i></span> Audit Logs
                </a>
                <a href="<?php echo url('logs/webhook'); ?>" class="menu-item <?php echo ($currentUrl === 'logs/webhook') ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="activity"></i></span> Webhook Logs
                </a>
                <a href="<?php echo url('logs/api'); ?>" class="menu-item <?php echo ($currentUrl === 'logs/api') ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="plug"></i></span> Outgoing API Logs
                </a>
            <?php else: ?>
                <!-- Society Admin Menu -->
                <a href="<?php echo url('borrowers'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'borrowers')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="users"></i></span> Borrowers
                </a>
                <a href="<?php echo url('loans'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'loans')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="credit-card"></i></span> Loans Accounts
                </a>
                <a href="<?php echo url('mandates'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'mandates')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="key-round"></i></span> AutoPay Mandates
                </a>

                <div style="margin: 10px 14px 4px 14px; font-size: 10px; text-transform: uppercase; color: var(--text-muted); font-weight: 700; letter-spacing: 0.8px;">Collections</div>
                
                <a href="<?php echo url('collections/today'); ?>" class="menu-item <?php echo ($currentUrl === 'collections/today') ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="calendar"></i></span> Today's Due
                </a>
                <a href="<?php echo url('collections/failed'); ?>" class="menu-item <?php echo ($currentUrl === 'collections/failed') ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="x-circle"></i></span> Failed Collections
                </a>
                <a href="<?php echo url('collections'); ?>" class="menu-item <?php echo ($currentUrl === 'collections') ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="history"></i></span> History Log
                </a>

                <div style="margin: 10px 14px 4px 14px; font-size: 10px; text-transform: uppercase; color: var(--text-muted); font-weight: 700; letter-spacing: 0.8px;">Reports</div>
                
                <a href="<?php echo url('reports/daily'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'reports/daily')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="trending-up"></i></span> Daily summary
                </a>
                <a href="<?php echo url('reports/monthly'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'reports/monthly')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="calendar-days"></i></span> Monthly breakups
                </a>
                <a href="<?php echo url('reports/borrower'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'reports/borrower')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="book-open"></i></span> Borrower Ledger
                </a>
                <a href="<?php echo url('reports/mandate'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'reports/mandate')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="shield-check"></i></span> Mandates Report
                </a>
                <a href="<?php echo url('reports/overdue'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'reports/overdue')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="alert-triangle"></i></span> Overdue list
                </a>
                <a href="<?php echo url('reports/settlement'); ?>" class="menu-item <?php echo (str_starts_with($currentUrl, 'reports/settlement')) ? 'active' : ''; ?>">
                    <span class="menu-icon"><i data-lucide="wallet"></i></span> Settlement MIDs
                </a>
            <?php endif; ?>

            <div style="margin: 10px 14px 4px 14px; font-size: 10px; text-transform: uppercase; color: var(--text-muted); font-weight: 700; letter-spacing: 0.8px;">Configuration</div>
            
            <a href="<?php echo url('settings'); ?>" class="menu-item <?php echo ($currentUrl === 'settings') ? 'active' : ''; ?>">
                <span class="menu-icon"><i data-lucide="settings"></i></span> System Settings
            </a>
            <a href="<?php echo url('settings/profile'); ?>" class="menu-item <?php echo ($currentUrl === 'settings/profile') ? 'active' : ''; ?>">
                <span class="menu-icon"><i data-lucide="user"></i></span> My Profile
            </a>
        </nav>

        <!-- Profile Section -->
        <div class="user-profile-section">
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($auth['full_name']); ?></span>
                <span class="user-role"><?php echo $auth['role'] === 'super_admin' ? 'Super Admin' : 'Institution Admin'; ?></span>
            </div>
            
            <!-- Secure CSRF Logout Form -->
            <form action="<?php echo url('logout'); ?>" method="POST" style="margin: 0; display: inline;">
                <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">
                <button type="submit" style="background: none; border: none; cursor: pointer; display: inline-flex; align-items: center; color: var(--text-muted); transition: var(--transition);" title="Logout" data-confirm="Are you sure you want to log out?">
                    <i data-lucide="log-out" style="width: 18px; height: 18px;"></i>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <main class="main-wrapper">
        <!-- Top Header Bar -->
        <header class="topbar">
            <div class="breadcrumb-section">
                <a href="<?php echo url('dashboard'); ?>">Mahacred</a> &gt; 
                <span><?php echo isset($title) ? htmlspecialchars($title) : 'System'; ?></span>
            </div>
            <div class="topbar-actions">
                <span style="font-size: 13px; font-weight: 500; color: var(--text-secondary); display: inline-flex; align-items: center; gap: 6px;">
                    <i data-lucide="clock" style="width: 14px; height: 14px;"></i> <?php echo date('d M Y, H:i'); ?>
                </span>
            </div>
        </header>

        <!-- Main Page Container -->
        <div class="content-body">
            
            <!-- Standard Flash Messages -->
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

            <!-- Render specific view content -->
            <?php echo $content; ?>

        </div>
    </main>
</div>

<!-- Toast Notifications Wrapper -->
<div class="toast-container"></div>

<script src="<?php echo url('assets/js/app.js'); ?>"></script>
<script>
    lucide.createIcons();
</script>
</body>
</html>
