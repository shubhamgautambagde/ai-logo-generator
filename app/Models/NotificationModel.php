<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class NotificationModel extends Model
{
    protected static ?string $table = 'notifications';

    public static function forUser(int $userId, int $limit = 10): array
    {
        return Db::all(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    public static function unreadCount(int $userId): int
    {
        return (int)Db::scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function markRead(int $id, int $userId): int
    {
        return Db::update('notifications', ['read_at' => date('Y-m-d H:i:s')], 'id = :id AND user_id = :uid', ['id' => $id, 'uid' => $userId]);
    }
}
