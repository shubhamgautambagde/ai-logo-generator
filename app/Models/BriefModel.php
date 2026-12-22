<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class BriefModel extends Model
{
    protected static ?string $table = 'brand_briefs';

    public static function listFor(?int $userId, string $guestId, int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT b.*, (SELECT COUNT(*) FROM logo_projects p WHERE p.brief_id = b.id) AS project_count
                FROM brand_briefs b
                WHERE (b.user_id = :uid OR b.guest_id = :gid)
                ORDER BY b.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
        return Db::all($sql, ['uid' => $userId, 'gid' => $guestId]);
    }

    public static function owned(int $id, ?int $userId, string $guestId): ?array
    {
        return Db::one(
            'SELECT * FROM brand_briefs WHERE id = :id AND (user_id = :uid OR guest_id = :gid)',
            ['id' => $id, 'uid' => $userId, 'gid' => $guestId]
        );
    }
}
