<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class QueueModel extends Model
{
    protected static ?string $table = 'job_queue';

    public static function due(int $limit = 10): array
    {
        return Db::all(
            'SELECT * FROM job_queue
             WHERE status = "pending" AND (run_after IS NULL OR run_after <= NOW())
             ORDER BY id ASC LIMIT ' . $limit
        );
    }

    public static function recent(int $limit = 20): array
    {
        return Db::all('SELECT id, job_type, status, attempts, last_error, created_at, finished_at
                        FROM job_queue ORDER BY id DESC LIMIT ' . $limit);
    }
}
