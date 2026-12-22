<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

abstract class Model
{
    protected static ?string $table = null;

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM `' . static::$table . '` WHERE id = ?', [$id]);
    }

    public static function create(array $data): int
    {
        return Db::insert(static::$table, $data);
    }

    public static function update(int $id, array $data): int
    {
        return Db::update(static::$table, $data, 'id = :id', ['id' => $id]);
    }

    public static function delete(int $id): int
    {
        return Db::delete(static::$table, 'id = :id', ['id' => $id]);
    }
}
