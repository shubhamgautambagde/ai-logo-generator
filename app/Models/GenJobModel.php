<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

class GenJobModel extends Model
{
    protected static ?string $table = 'generation_jobs';

    public static function recent(int $limit = 20): array
    {
        return Db::all('SELECT * FROM generation_jobs ORDER BY id DESC LIMIT ' . $limit);
    }

    public static function byStatus(string $status): array
    {
        return Db::all('SELECT * FROM generation_jobs WHERE status = ? ORDER BY id ASC LIMIT 50', [$status]);
    }

    public static function stats(): array
    {
        return [
            'queued'    => (int)Db::scalar("SELECT COUNT(*) FROM generation_jobs WHERE status = 'queued'"),
            'running'  => (int)Db::scalar("SELECT COUNT(*) FROM generation_jobs WHERE status = 'running'"),
            'succeeded' => (int)Db::scalar("SELECT COUNT(*) FROM generation_jobs WHERE status = 'succeeded'"),
            'failed'   => (int)Db::scalar("SELECT COUNT(*) FROM generation_jobs WHERE status = 'failed'"),
        ];
    }
}
