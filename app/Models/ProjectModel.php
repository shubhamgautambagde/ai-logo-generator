<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class ProjectModel extends Model
{
    protected static ?string $table = 'logo_projects';

    public static function listFor(?int $userId, string $guestId, int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT p.*, b.company_name, b.industry,
                       (SELECT COUNT(*) FROM concepts c WHERE c.project_id = p.id) AS concept_count
                FROM logo_projects p
                JOIN brand_briefs b ON b.id = p.brief_id
                WHERE (p.user_id = :uid OR p.guest_id = :gid)
                ORDER BY p.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
        return Db::all($sql, ['uid' => $userId, 'gid' => $guestId]);
    }

    public static function owned(int $id, ?int $userId, string $guestId): ?array
    {
        return Db::one(
            'SELECT p.*, b.company_name, b.tagline, b.industry, b.mood, b.symbol_style, b.audience,
                    b.preferred_palette_id, b.brief_data
             FROM logo_projects p
             JOIN brand_briefs b ON b.id = p.brief_id
             WHERE p.id = :id AND (p.user_id = :uid OR p.guest_id = :gid)',
            ['id' => $id, 'uid' => $userId, 'gid' => $guestId]
        );
    }

    public static function recentFor(?int $userId, string $guestId, int $limit = 5): array
    {
        return self::listFor($userId, $guestId, $limit, 0);
    }
}
