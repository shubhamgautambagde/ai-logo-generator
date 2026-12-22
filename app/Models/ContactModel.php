<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class ContactModel extends Model
{
    protected static ?string $table = 'contact_messages';

    public static function list(array $filters, int $limit, int $offset): array
    {
        $sql = 'SELECT * FROM contact_messages WHERE 1=1';
        $params = [];
        if (!empty($filters['status'])) {
            $sql .= ' AND status = :status';
            $params['status'] = $filters['status'];
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
        return Db::all($sql, $params);
    }
}
