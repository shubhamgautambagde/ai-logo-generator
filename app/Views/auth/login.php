<section class="auth-section">
    <div class="auth-card">
        <h1>Sign in</h1>
        <form method="post" action="/auth/login" class="form-stack">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next ?? '') ?>">
            <div class="form-row">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required maxlength="190" value="<?= old('email') ?>" autocomplete="email">
            </div>
            <div class="form-row">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-primary btn-block" type="submit">Sign in</button>
        </form>
        <p class="auth-alt"><a href="/auth/forgot-password">Forgot password?</a> · <a href="/auth/register">Create account</a></p>
    </div>
</section>
