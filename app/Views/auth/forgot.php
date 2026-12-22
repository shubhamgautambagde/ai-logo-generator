<section class="auth-section">
    <div class="auth-card">
        <h1>Reset password</h1>
        <p class="muted">Enter your email and a reset link will be queued. It expires in one hour.</p>
        <form method="post" action="/auth/forgot-password" class="form-stack">
            <?= csrf_field() ?>
            <div class="form-row">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required maxlength="190" value="<?= old('email') ?>" autocomplete="email">
            </div>
            <button class="btn btn-primary btn-block" type="submit">Send reset link</button>
        </form>
        <p class="auth-alt"><a href="/auth/login">Back to sign in</a></p>
    </div>
</section>
