<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class ConceptModel extends Model
{
    protected static ?string $table = 'concepts';

    public static function forProject(int $projectId): array
    {
        return Db::all(
            'SELECT * FROM concepts WHERE project_id = ? ORDER BY seq_no ASC',
            [$projectId]
        );
    }

    public static function owned(int $id, int $projectId): ?array
    {
        return Db::one(
            'SELECT * FROM concepts WHERE id = ? AND project_id = ?',
            [$id, $projectId]
        );
    }

    public static function countForProject(int $projectId): int
    {
        return (int)Db::scalar('SELECT COUNT(*) FROM concepts WHERE project_id = ?', [$projectId]);
    }
}
