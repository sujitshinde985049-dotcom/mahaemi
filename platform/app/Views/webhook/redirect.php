<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mandate Verification - Mahacred</title>
    <!-- Modern Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo url('assets/css/app.css'); ?>">
    <style>
        :root {
            --bg-dark: #09090b;
            --card-bg: rgba(20, 20, 23, 0.6);
            --border-glow: rgba(124, 58, 237, 0.15);
            --success-glow: rgba(16, 185, 129, 0.2);
            --danger-glow: rgba(239, 68, 68, 0.2);
            --text-primary: #f4f4f5;
            --text-secondary: #a1a1aa;
            --text-muted: #71717a;
            --primary: #7c3aed;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-dark);
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(124, 58, 237, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 90% 80%, rgba(16, 185, 129, 0.05) 0%, transparent 50%);
            color: var(--text-primary);
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-x: hidden;
        }

        .status-container {
            width: 100%;
            max-width: 480px;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border-glow);
            border-radius: 24px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.7), 0 0 50px 0 rgba(124, 58, 237, 0.05);
            position: relative;
            overflow: hidden;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .status-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), #a78bfa);
            transition: all 0.5s ease;
        }

        .status-container.success-mode::before {
            background: linear-gradient(90deg, var(--success), #34d399);
        }

        .status-container.error-mode::before {
            background: linear-gradient(90deg, var(--danger), #f87171);
        }

        /* Status Icons & Animations */
        .icon-wrapper {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            position: relative;
            transition: all 0.5s ease;
        }

        /* Loader Icon styling */
        .loader-icon {
            border: 3px solid rgba(124, 58, 237, 0.1);
            border-top: 3px solid var(--primary);
            border-radius: 50%;
            width: 72px;
            height: 72px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Success Checkmark Anim */
        .success-mode .icon-wrapper {
            background-color: rgba(16, 185, 129, 0.1);
            border: 2px solid var(--success);
            color: var(--success);
            box-shadow: 0 0 20px 0 var(--success-glow);
        }

        /* Failure Cross Anim */
        .error-mode .icon-wrapper {
            background-color: rgba(239, 68, 68, 0.1);
            border: 2px solid var(--danger);
            color: var(--danger);
            box-shadow: 0 0 20px 0 var(--danger-glow);
        }

        /* Status text and subtexts */
        h1 {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 12px;
            letter-spacing: -0.02em;
            background: linear-gradient(135deg, #ffffff, #a1a1aa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        p {
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.6;
            margin: 0 0 30px;
        }

        /* Guide list styling */
        .info-box {
            background-color: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            padding: 20px;
            border-radius: 16px;
            font-size: 13px;
            color: var(--text-secondary);
            text-align: left;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .info-box-title {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .info-box ul {
            margin: 0;
            padding-left: 20px;
        }

        .info-box li {
            margin-bottom: 6px;
        }

        .info-box li:last-child {
            margin-bottom: 0;
        }

        /* Interactive Buttons */
        .action-btn {
            width: 100%;
            padding: 14px 24px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            outline: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #6d28d9);
            color: #ffffff;
            box-shadow: 0 4px 12px 0 rgba(124, 58, 237, 0.25);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(124, 58, 237, 0.35);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.15);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #dc2626);
            color: #ffffff;
            box-shadow: 0 4px 12px 0 rgba(239, 68, 68, 0.25);
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(239, 68, 68, 0.35);
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.4s ease-out forwards;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10deg); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="status-container" id="statusCard">
    <div id="loaderArea" class="fade-in">
        <div class="icon-wrapper" style="box-shadow: none;">
            <div class="loader-icon"></div>
        </div>
        <h1 id="statusTitle">Verifying Mandate Status...</h1>
        <p id="statusMsg">We are checking your AutoPay mandate registration status with PhonePe. Please do not close or refresh this window.</p>
    </div>

    <div id="successArea" style="display: none;" class="fade-in">
        <div class="icon-wrapper">✓</div>
        <h1>Mandate Setup Successful!</h1>
        <p>Your recurring payment authorization request has been successfully registered and activated via PhonePe.</p>
        <div class="info-box">
            <div class="info-box-title">📌 What happens next:</div>
            <ul>
                <li>Your bank has successfully authorized your Co-operative AutoPay mandate.</li>
                <li>EMI installments will be automatically debited as per your loan schedule.</li>
                <li>You will receive an SMS pre-notification 24 hours before any debit transaction.</li>
            </ul>
        </div>
        <button onclick="window.close()" class="action-btn btn-primary">Close Window</button>
    </div>

    <div id="failedArea" style="display: none;" class="fade-in">
        <div class="icon-wrapper">✗</div>
        <h1 style="color: var(--danger);">Mandate Registration Failed</h1>
        <p id="failReasonMsg">The mandate authorization was declined or cancelled. Recurring payment setup could not be completed.</p>
        <div class="info-box" style="border-color: rgba(239, 68, 68, 0.1);">
            <div class="info-box-title" style="color: var(--danger);">❌ Details:</div>
            <div id="failDetails" style="font-size: 13px; color: var(--text-secondary);">Reason: User cancelled or bank verification failed. Please try registering the mandate again or contact support.</div>
        </div>
        <button onclick="window.close()" class="action-btn btn-danger">Close Window</button>
    </div>

    <div id="pendingArea" style="display: none;" class="fade-in">
        <div class="icon-wrapper" style="background-color: rgba(245, 158, 11, 0.1); border: 2px solid var(--warning); color: var(--warning); box-shadow: 0 0 20px 0 rgba(245, 158, 11, 0.2);">⏰</div>
        <h1>Authorization Pending</h1>
        <p>The transaction is still being processed by your bank/PhonePe. This might take a few moments.</p>
        <div class="info-box">
            <div class="info-box-title">📌 Next Steps:</div>
            <ul>
                <li>You can safely close this browser window now.</li>
                <li>We will continue checking the status in the background.</li>
                <li>Once the bank completes the verification, your mandate will be updated on the portal.</li>
            </ul>
        </div>
        <button onclick="window.close()" class="action-btn btn-secondary">Close Window</button>
    </div>
</div>

<script>
    (function() {
        const urlParams = new URLSearchParams(window.location.search);
        const subId = urlParams.get('merchantSubscriptionId') || '';
        const orderId = urlParams.get('merchantOrderId') || '';

        const statusCard = document.getElementById('statusCard');
        const loaderArea = document.getElementById('loaderArea');
        const successArea = document.getElementById('successArea');
        const failedArea = document.getElementById('failedArea');
        const pendingArea = document.getElementById('pendingArea');
        const failReasonMsg = document.getElementById('failReasonMsg');
        const failDetails = document.getElementById('failDetails');

        if (!subId) {
            // Fallback if no subId is in URL
            showPending();
            return;
        }

        let pollCount = 0;
        const maxPolls = 15; // Poll up to 15 times (approx 40 seconds)
        const pollInterval = 2500; // Poll every 2.5 seconds

        function checkStatus() {
            pollCount++;
            
            // Build request URL
            const url = `<?php echo url('webhook/phonepe/status'); ?>?merchantSubscriptionId=${encodeURIComponent(subId)}&merchantOrderId=${encodeURIComponent(orderId)}`;
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    const status = (data.status || 'PENDING').toUpperCase();
                    
                    if (status === 'ACTIVE') {
                        showSuccess();
                    } else if (status === 'FAILED' || status === 'DECLINED' || status === 'CANCELLED' || status === 'REVOKED') {
                        showFailed(data.failure_reason || 'Mandate was declined or cancelled during authentication.');
                    } else {
                        // Still pending, continue polling or timeout
                        if (pollCount >= maxPolls) {
                            showPending();
                        } else {
                            setTimeout(checkStatus, pollInterval);
                        }
                    }
                })
                .catch(err => {
                    console.error("Error checking mandate status: ", err);
                    if (pollCount >= maxPolls) {
                        showPending();
                    } else {
                        setTimeout(checkStatus, pollInterval);
                    }
                });
        }

        function showSuccess() {
            loaderArea.style.display = 'none';
            pendingArea.style.display = 'none';
            failedArea.style.display = 'none';
            successArea.style.display = 'block';
            statusCard.className = 'status-container success-mode';
        }

        function showFailed(reason) {
            loaderArea.style.display = 'none';
            pendingArea.style.display = 'none';
            successArea.style.display = 'none';
            failedArea.style.display = 'block';
            failDetails.innerText = reason;
            statusCard.className = 'status-container error-mode';
        }

        function showPending() {
            loaderArea.style.display = 'none';
            successArea.style.display = 'none';
            failedArea.style.display = 'none';
            pendingArea.style.display = 'block';
            statusCard.className = 'status-container';
        }

        // Start polling after 1 second delay
        setTimeout(checkStatus, 1000);
    })();
</script>
</body>
</html>
