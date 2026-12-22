<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class PlanModel extends Model
{
    protected static ?string $table = 'plans';

    public static function active(): array
    {
        return Db::all('SELECT * FROM plans WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    }

    public static function bySlug(string $slug): ?array
    {
        return Db::one('SELECT * FROM plans WHERE slug = ?', [$slug]);
    }

    public static function all(): array
    {
        return Db::all('SELECT * FROM plans ORDER BY sort_order ASC, id ASC');
    }
}
