<form action="<?php echo url('login'); ?>" method="POST">
    <input type="hidden" name="_csrf_token" value="<?php echo $csrfToken; ?>">

    <div class="form-group">
        <label class="form-label" for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="name@credit-society.com" required autofocus>
    </div>

    <div class="form-group">
        <div class="flex-between">
            <label class="form-label" for="password">Password</label>
            <a href="<?php echo url('forgot-password'); ?>" style="font-size: 12px; color: var(--primary); text-decoration: none; margin-bottom: 8px;">Forgot?</a>
        </div>
        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
    </div>

    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
        Sign In
    </button>
</form>
