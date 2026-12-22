<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class UserModel extends Model
{
    protected static ?string $table = 'users';

    public static function findByEmail(string $email): ?array
    {
        return Db::one('SELECT * FROM users WHERE email = ? LIMIT 1', [strtolower(trim($email))]);
    }

    public static function search(array $filters, int $limit, int $offset): array
    {
        $sql = 'SELECT id, email, full_name, role, status, plan_id, credits_balance, created_at, last_login_at
                FROM users WHERE status <> "deleted"';
        $params = [];
        if (!empty($filters['q'])) {
            $sql .= ' AND (email LIKE :q OR full_name LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['role'])) {
            $sql .= ' AND role = :role';
            $params['role'] = $filters['role'];
        }
        if (!empty($filters['status'])) {
            $sql .= ' AND status = :status';
            $params['status'] = $filters['status'];
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
        return Db::all($sql, $params);
    }

    public static function countFiltered(array $filters): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM users WHERE status <> "deleted"';
        $params = [];
        if (!empty($filters['q'])) {
            $sql .= ' AND (email LIKE :q OR full_name LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['role'])) {
            $sql .= ' AND role = :role';
            $params['role'] = $filters['role'];
        }
        if (!empty($filters['status'])) {
            $sql .= ' AND status = :status';
            $params['status'] = $filters['status'];
        }
        return (int)Db::scalar($sql, $params);
    }

    public static function stats(): array
    {
        return [
            'total'      => (int)Db::scalar('SELECT COUNT(*) FROM users WHERE status <> "deleted"'),
            'admins'     => (int)Db::scalar('SELECT COUNT(*) FROM users WHERE role = "admin" AND status <> "deleted"'),
            'locked'    => (int)Db::scalar('SELECT COUNT(*) FROM users WHERE status = "locked"'),
            'new_week'  => (int)Db::scalar('SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'),
        ];
    }

    /** Move session-owned guest rows to the newly registered account. */
    public static function migrateGuestRows(int $userId, string $guestId): void
    {
        foreach (['brand_briefs', 'logo_projects', 'exports'] as $table) {
            Db::query(
                "UPDATE `$table` SET user_id = :uid WHERE guest_id = :gid AND user_id IS NULL",
                ['uid' => $userId, 'gid' => $guestId]
            );
        }
    }

    public static function softDelete(int $id): void
    {
        Db::update('users', ['status' => 'deleted', 'deleted_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $id]);
    }
}
