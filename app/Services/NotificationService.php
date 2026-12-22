<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\NotificationModel;

class NotificationService
{
    public static function push(int $userId, string $type, string $title, string $body = ''): int
    {
        return NotificationModel::create([
            'user_id'   => $userId,
            'type'      => $type,
            'title'     => mb_substr($title, 0, 160),
            'body'      => $body,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
