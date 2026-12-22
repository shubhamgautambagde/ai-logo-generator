<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class ExportModel extends Model
{
    protected static ?string $table = 'exports';

    public static function listFor(?int $userId, string $guestId, int $limit = 30, int $offset = 0): array
    {
        return Db::all(
            'SELECT * FROM exports
             WHERE user_id = :uid OR guest_id = :gid
             ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            ['uid' => $userId, 'gid' => $guestId]
        );
    }

    public static function owned(int $id, ?int $userId, string $guestId): ?array
    {
        return Db::one(
            'SELECT * FROM exports WHERE id = :id AND (user_id = :uid OR guest_id = :gid)',
            ['id' => $id, 'uid' => $userId, 'gid' => $guestId]
        );
    }

    public static function recent(int $limit = 10): array
    {
        return Db::all(
            'SELECT e.*, u.email, u.full_name FROM exports e
             LEFT JOIN users u ON u.id = e.user_id
             ORDER BY e.id DESC LIMIT ' . $limit
        );
    }

    public static function stats(): array
    {
        return [
            'total'  => (int)Db::scalar('SELECT COUNT(*) FROM exports'),
            'svg'    => (int)Db::scalar("SELECT COUNT(*) FROM exports WHERE format = 'svg'"),
            'png'    => (int)Db::scalar("SELECT COUNT(*) FROM exports WHERE format = 'png'"),
            'this_week' => (int)Db::scalar('SELECT COUNT(*) FROM exports WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'),
        ];
    }
}
