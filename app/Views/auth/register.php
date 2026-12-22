<section class="auth-section">
    <div class="auth-card">
        <h1>Create your account</h1>
        <p class="muted">Save your briefs, concept history and exports across sessions.</p>
        <form method="post" action="/auth/register" class="form-stack">
            <?= csrf_field() ?>
            <div class="form-row">
                <label for="name">Full name</label>
                <input id="name" name="name" required maxlength="120" value="<?= old('name') ?>" autocomplete="name">
            </div>
            <div class="form-row">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required maxlength="190" value="<?= old('email') ?>" autocomplete="email">
            </div>
            <div class="form-row">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password">
                <small class="muted">At least 10 characters with a letter and a digit.</small>
            </div>
            <div class="form-row">
                <label for="password_confirm">Confirm password</label>
                <input id="password_confirm" name="password_confirm" type="password" required minlength="10" autocomplete="new-password">
            </div>
            <button class="btn btn-primary btn-block" type="submit">Create account</button>
        </form>
        <p class="auth-alt">Already registered? <a href="/auth/login">Sign in</a></p>
    </div>
</section>
