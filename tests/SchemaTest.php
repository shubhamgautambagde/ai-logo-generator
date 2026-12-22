<?php
declare(strict_types=1);

use App\Core\Db;

class SchemaTest
{
    public static function run(): array
    {
        $assertions = 0;
        try {
            $pdo = Db::pdo();
        } catch (\Throwable $e) {
            return ['assertions' => 0, 'skipped' => 'Database unavailable: ' . $e->getMessage()];
        }

        $expected = [
            'users', 'plans', 'subscriptions', 'payment_transactions', 'usage_events',
            'roles', 'permissions', 'role_permissions', 'workspaces', 'workspace_members',
            'settings', 'audit_logs', 'notifications', 'auth_sessions', 'password_reset_tokens',
            'webhook_events', 'rate_limits', 'job_queue', 'generation_jobs',
            'brand_briefs', 'logo_projects', 'concepts', 'logo_layers', 'palettes',
            'exports', 'contact_messages',
        ];
        foreach ($expected as $table) {
            $exists = (bool)$pdo->query("SHOW TABLES LIKE " . $pdo->quote($table))->fetchColumn();
            test_assert($exists === true, "table $table exists", $assertions);
        }

        $cols = $pdo->query('SHOW COLUMNS FROM exports')->fetchAll(\PDO::FETCH_COLUMN, 0);
        foreach (['provenance', 'sha256', 'format', 'file_path'] as $col) {
            test_assert(in_array($col, $cols, true), "exports.$col present", $assertions);
        }
        $engine = (string)$pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'")->fetchColumn();
        test_assert(strtolower($engine) === 'innodb', 'users table uses InnoDB', $assertions);
        $charset = (string)$pdo->query("SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'")->fetchColumn();
        test_assert(str_contains($charset, 'utf8mb4'), 'utf8mb4 collation', $assertions);

        return ['assertions' => $assertions];
    }
}
