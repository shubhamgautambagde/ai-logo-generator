<?php
declare(strict_types=1);

/**
 * Temporary web installer. Removed/locked after a successful install (install/.locked).
 * It only creates schema in an EMPTY database and never drops existing data.
 */
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/install/lib.php';

if (installer_locked()) {
    http_response_code(403);
    echo '<!doctype html><meta charset="utf-8"><title>Installer locked</title><body style="font-family:sans-serif;padding:2rem"><h1>Installer locked</h1><p>The installer has completed and was disabled for security. Delete <code>install/.locked</code> only after backing up, and re-run on a fresh database.</p><a href="/">Home</a></body>';
    exit;
}

$errors = [];
$done = false;
$checks = installer_env_check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = [
        'host' => trim((string)($_POST['db_host'] ?? '127.0.0.1')),
        'port' => (int)($_POST['db_port'] ?? 3306),
        'name' => trim((string)($_POST['db_name'] ?? '')),
        'user' => trim((string)($_POST['db_user'] ?? '')),
        'pass' => (string)($_POST['db_pass'] ?? ''),
    ];
    $adminEmail = strtolower(trim((string)($_POST['admin_email'] ?? '')));
    $adminPass = (string)($_POST['admin_password'] ?? '');
    $adminName = trim((string)($_POST['admin_name'] ?? 'Administrator'));

    if ($db['name'] === '' || $db['user'] === '') {
        $errors[] = 'Database name and user are required.';
    }
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid administrator email.';
    }
    if (strlen($adminPass) < 10) {
        $errors[] = 'Administrator password must be at least 10 characters.';
    }
    foreach ($checks as $check) {
        if (!$check['ok'] && str_starts_with($check['item'], 'extension')) {
            $errors[] = 'Missing required PHP ' . $check['item'];
        }
    }

    if (!$errors) {
        try {
            $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";
            $pdo = new PDO($dsn, $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            if (installer_db_exists($pdo, $db['name'])) {
                $errors[] = 'That database already contains tables. Choose an empty database — this installer never drops data.';
            } else {
                $schema = APP_ROOT . '/database/schema.sql';
                $seeds = APP_ROOT . '/database/seeds/plans_palettes.sql';
                installer_import_file($pdo, $schema);
                installer_import_file($pdo, $seeds);
                installer_write_config($db, (string)($_POST['app_env'] ?? 'local'));
                // Reload config so bootstrap-based helpers work for the first admin row.
                $GLOBALS['app_config']['installed'] = true;
                $GLOBALS['app_config']['db'] = $db;
                installer_create_admin($pdo, $adminEmail, $adminPass, $adminName);
                installer_lock();
                $done = true;
                \App\Core\Session::flash('ok', 'Installation complete. Sign in with the administrator account you created.');
                header('Location: /auth/login');
                exit;
            }
        } catch (\Throwable $e) {
            $errors[] = 'Database/install error: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex,nofollow">
    <title>Install · AI Logo Generator</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="minimal-shell">
<main class="minimal-main">
    <div class="panel">
        <h1>Installation wizard</h1>
        <p class="muted small">Clean install only. Existing tables are never dropped or altered.</p>
        <?php if ($done): ?><p>Installation complete.</p><?php endif; ?>
        <?php foreach ($errors as $err): ?><p class="flash flash-error"><?= htmlspecialchars($err) ?></p><?php endforeach; ?>
        <h2>Environment check</h2>
        <ul class="notice-list">
            <?php foreach ($checks as $c): ?>
                <li><?= $c['ok'] ? '✓' : '✗' ?> <?= htmlspecialchars($c['item']) ?>
                    <?php if ($c['note']): ?><span class="muted small">— <?= htmlspecialchars($c['note']) ?></span><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <form method="post" class="form-stack">
            <h2>Database (empty database required)</h2>
            <div class="form-grid-2">
                <div class="form-row"><label>Host</label><input name="db_host" value="127.0.0.1"></div>
                <div class="form-row"><label>Port</label><input name="db_port" type="number" value="3306"></div>
                <div class="form-row"><label>Database name</label><input name="db_name" required></div>
                <div class="form-row"><label>Database user</label><input name="db_user" required></div>
                <div class="form-row"><label>Database password</label><input name="db_pass" type="password" autocomplete="new-password"></div>
                <div class="form-row"><label>Environment</label>
                    <select name="app_env"><option value="local">local</option><option value="testing">testing</option><option value="production">production</option></select>
                </div>
            </div>
            <h2>First administrator</h2>
            <div class="form-row"><label>Name</label><input name="admin_name" value="Administrator" required></div>
            <div class="form-row"><label>Email</label><input name="admin_email" type="email" required></div>
            <div class="form-row"><label>Password (min. 10 chars)</label><input name="admin_password" type="password" required minlength="10" autocomplete="new-password"></div>
            <button class="btn btn-primary btn-block" type="submit">Install application</button>
        </form>
    </div>
</main>
</body>
</html>
