<?php /** @var array $user @var array $sessions */ ?>
<div class="page-head"><h1>Profile &amp; security</h1></div>
<div class="panel-grid">
    <section class="panel">
        <h2>Account details</h2>
        <form method="post" action="/app/profile" class="form-stack">
            <?= csrf_field() ?>
            <div class="form-row">
                <label for="full_name">Full name</label>
                <input id="full_name" name="full_name" required maxlength="120" value="<?= e($user['full_name']) ?>">
            </div>
            <div class="form-grid-2">
                <div class="form-row">
                    <label for="locale">Locale</label>
                    <select id="locale" name="locale">
                        <?php foreach (['en' => 'English', 'de' => 'Deutsch', 'es' => 'Español', 'fr' => 'Français'] as $code => $label): ?>
                            <option value="<?= $code ?>" <?= $user['locale'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="timezone">Timezone</label>
                    <input id="timezone" name="timezone" maxlength="64" value="<?= e($user['timezone']) ?>">
                </div>
            </div>
            <p class="muted small">Email: <?= e($user['email']) ?></p>
            <button class="btn btn-primary" type="submit">Save profile</button>
        </form>
    </section>

    <section class="panel">
        <h2>Change password</h2>
        <form method="post" action="/app/profile/password" class="form-stack">
            <?= csrf_field() ?>
            <div class="form-row">
                <label for="current_password">Current password</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
            </div>
            <div class="form-row">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password">
            </div>
            <div class="form-row">
                <label for="password_confirm">Confirm new password</label>
                <input id="password_confirm" name="password_confirm" type="password" required minlength="10" autocomplete="new-password">
            </div>
            <button class="btn btn-primary" type="submit">Update password</button>
        </form>
    </section>

    <section class="panel">
        <h2>Active sessions</h2>
        <?php if (!$sessions): ?><p class="empty-state">No recorded sessions.</p><?php else: ?>
            <ul class="notice-list">
                <?php foreach ($sessions as $s): ?>
                    <li>
                        <span><?= e($s['ip']) ?> · <?= e($s['user_agent']) ?></span>
                        <time><?= e(htmldatetime($s['last_active_at'])) ?></time>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Data and deletion</h2>
        <p><a class="btn btn-ghost" href="/app/profile/export">Download my data (JSON)</a></p>
        <form method="post" action="/app/profile/delete" class="form-stack danger-zone" data-confirm="Permanently delete this account and anonymize its records?">
            <?= csrf_field() ?>
            <div class="form-row">
                <label for="password">Confirm password to delete account</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-danger" type="submit">Delete account</button>
        </form>
    </section>
</div>
