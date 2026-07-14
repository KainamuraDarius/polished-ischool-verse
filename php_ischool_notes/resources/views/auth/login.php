<main class="login-card">
    <header class="login-header">
        <span class="login-logo">S</span>
        <span>
            <strong>SMA Digital Learning</strong>
            <small>Student and teacher sign in</small>
        </span>
    </header>

    <section class="login-body">
        <h1>Welcome back</h1>

        <?php if (! empty($error)): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/login">
            <?= csrf_field() ?>
            <label class="field">
                <span>School ID</span>
                <input name="login_id" value="<?= e((string) old('login_id')) ?>" autocomplete="username" placeholder="25-17442" autofocus>
            </label>
            <label class="field">
                <span>Password</span>
                <input name="password" type="password" autocomplete="current-password" placeholder="Password">
            </label>

            <div class="form-row">
                <label class="check-line">
                    <input type="checkbox" name="remember" value="1">
                    <span>Remember me</span>
                </label>
                <a href="#">Forgot password?</a>
            </div>

            <button class="primary-button" type="submit">Sign In</button>
        </form>
    </section>
</main>
