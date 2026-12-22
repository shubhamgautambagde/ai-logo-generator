<section class="auth-section">
    <div class="auth-card">
        <h1>Choose a new password</h1>
        <form method="post" action="/auth/reset-password" class="form-stack">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="form-row">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password">
            </div>
            <div class="form-row">
                <label for="password_confirm">Confirm new password</label>
                <input id="password_confirm" name="password_confirm" type="password" required minlength="10" autocomplete="new-password">
            </div>
            <button class="btn btn-primary btn-block" type="submit">Update password</button>
        </form>
    </div>
</section>
