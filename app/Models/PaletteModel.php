<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class PaletteModel extends Model
{
    protected static ?string $table = 'palettes';

    public static function system(): array
    {
        return Db::all('SELECT * FROM palettes WHERE is_system = 1 AND status = "active" ORDER BY id ASC');
    }

    public static function active(): array
    {
        return Db::all('SELECT * FROM palettes WHERE status = "active" ORDER BY is_system DESC, id ASC');
    }
}
