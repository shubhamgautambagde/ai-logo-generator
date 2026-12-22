<?php
declare(strict_types=1);

/**
 * CLI installer for hosts without a web wizard (cPanel SSH or local VM).
 * Required environment variables:
 *   DB_NAME DB_USER DB_PASS  (DB_HOST default 127.0.0.1, DB_PORT default 3306)
 *   ADMIN_EMAIL ADMIN_PASSWORD ADMIN_NAME
 * Optional: APP_ENV=local|testing|production
 * Usage: php8.3 install/cli_install.php
 */
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

if (installer_locked()) {
    fwrite(STDERR, "Installer already locked (install/.locked). Remove it only for a fresh reinstall.\n");
    exit(1);
}

$db = [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => (int)(getenv('DB_PORT') ?: 3306),
    'name' => (string)(getenv('DB_NAME') ?: ''),
    'user' => (string)(getenv('DB_USER') ?: ''),
    'pass' => (string)(getenv('DB_PASS') ?: ''),
];
if ($db['name'] === '' || $db['user'] === '') {
    fwrite(STDERR, "DB_NAME and DB_USER are required.\n");
    exit(1);
}
$adminEmail = (string)(getenv('ADMIN_EMAIL') ?: '');
$adminPass = (string)(getenv('ADMIN_PASSWORD') ?: '');
$adminName = (string)(getenv('ADMIN_NAME') ?: 'Administrator');
if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 10) {
    fwrite(STDERR, "ADMIN_EMAIL valid and ADMIN_PASSWORD (min. 10 chars) required.\n");
    exit(1);
}

try {
    $pdo = new PDO(
        "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",
        $db['user'],
        $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    if (installer_db_exists($pdo, $db['name'])) {
        fwrite(STDERR, "Database '{$db['name']}' already contains tables; refusing to overwrite.\n");
        exit(1);
    }
    $count1 = installer_import_file($pdo, APP_ROOT . '/database/schema.sql');
    $count2 = installer_import_file($pdo, APP_ROOT . '/database/seeds/plans_palettes.sql');
    installer_write_config($db, getenv('APP_ENV') ?: 'local');
    $GLOBALS['app_config']['installed'] = true;
    $GLOBALS['app_config']['db'] = $db;
    $adminId = installer_create_admin($pdo, $adminEmail, $adminPass, $adminName);
    installer_lock();
    echo "Installed: {$count1} schema statements, {$count2} seed statements; admin user #{$adminId}.\n";
} catch (\Throwable $e) {
    fwrite(STDERR, 'Install failed: ' . $e->getMessage() . "\n");
    exit(1);
}
