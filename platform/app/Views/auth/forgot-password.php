<form action="<?php echo url('forgot-password'); ?>" method="POST">
    <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">

    <div style="margin-bottom: 20px; font-size: 13px; color: var(--text-secondary); text-align: center; line-height: 1.6;">
        Enter your registered email address below, and we will send you instructions to reset your password.
    </div>

    <div class="form-group">
        <label class="form-label" for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="name@credit-society.com" required autofocus>
    </div>

    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
        Send Reset Link
    </button>

    <div style="text-align: center; margin-top: 24px;">
        <a href="<?php echo url('login'); ?>" style="font-size: 14px; color: var(--text-muted); text-decoration: none; font-weight: 500;">
            ← Back to Login
        </a>
    </div>
</form>
