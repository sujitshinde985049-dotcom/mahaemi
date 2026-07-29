<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mandate Registration - Mahacred</title>
    <link rel="stylesheet" href="<?php echo url('assets/css/app.css'); ?>">
</head>
<body style="background: radial-gradient(circle at 10% 20%, rgba(16, 185, 129, 0.05) 0%, transparent 90%), var(--bg-main);">

<div style="min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;">
    <div class="card" style="width: 100%; max-width: 480px; text-align: center; padding: 40px; border: 1px solid var(--border-accent); box-shadow: var(--shadow-glow);">
        <div class="card-glow"></div>
        
        <div style="width: 72px; height: 72px; border-radius: 50px; background-color: var(--success-bg); border: 2px solid var(--success); display: inline-flex; align-items: center; justify-content: center; font-size: 32px; margin-bottom: 24px; color: var(--success); animation: pulse 2s infinite;">
            ✓
        </div>

        <h1 style="font-size: 24px; font-weight: 700; margin-bottom: 12px; background: linear-gradient(135deg, #FFF, var(--text-secondary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
            AutoPay Mandate Submitted!
        </h1>
        
        <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.6; margin-bottom: 24px;">
            Thank you! Your recurring payment authorization request has been successfully submitted via PhonePe.
        </p>

        <div style="background-color: rgba(255,255,255,0.01); border: 1px solid var(--border-glow); padding: 16px; border-radius: var(--radius-sm); font-size: 13px; color: var(--text-muted); text-align: left; line-height: 1.5; margin-bottom: 24px;">
            📌 <strong>Next Steps:</strong>
            <ul style="margin-left: 18px; margin-top: 6px; display: flex; flex-direction: column; gap: 4px;">
                <li>The mandate verification will be processed by your bank.</li>
                <li>Your financial institution will activate collections shortly.</li>
                <li>You can close this browser tab safely now.</li>
            </ul>
        </div>

        <button onclick="window.close()" class="btn btn-primary" style="width: 100%;">
            Close Window
        </button>
    </div>
</div>

<style>
@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
    }
}
</style>
</body>
</html>
