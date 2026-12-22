<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class AuditModel extends Model
{
    protected static ?string $table = 'audit_logs';

    public static function filtered(array $filters, int $limit, int $offset): array
    {
        $sql = 'SELECT a.*, u.email, u.full_name FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id WHERE 1=1';
        $params = [];
        if (!empty($filters['action'])) {
            $sql .= ' AND a.action LIKE :action';
            $params['action'] = '%' . $filters['action'] . '%';
        }
        if (!empty($filters['entity_type'])) {
            $sql .= ' AND a.entity_type = :et';
            $params['et'] = $filters['entity_type'];
        }
        if (!empty($filters['user_id'])) {
            $sql .= ' AND a.user_id = :uid';
            $params['uid'] = (int)$filters['user_id'];
        }
        $sql .= ' ORDER BY a.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
        return Db::all($sql, $params);
    }

    public static function countFiltered(array $filters): int
    {
        $sql = 'SELECT COUNT(*) FROM audit_logs a WHERE 1=1';
        $params = [];
        if (!empty($filters['action'])) {
            $sql .= ' AND a.action LIKE :action';
            $params['action'] = '%' . $filters['action'] . '%';
        }
        if (!empty($filters['entity_type'])) {
            $sql .= ' AND a.entity_type = :et';
            $params['et'] = $filters['entity_type'];
        }
        return (int)Db::scalar($sql, $params);
    }
}
