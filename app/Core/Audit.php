<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Append-only audit trail for security-relevant and state-changing actions.
 * Detail payloads must never contain passwords, tokens or API keys.
 */
class Audit
{
    public static function log(string $action, string $entityType = '', ?int $entityId = null, array $detail = []): void
    {
        if (!Config::installed()) {
            return;
        }
        try {
            Db::insert('audit_logs', [
                'user_id'    => Auth::id(),
                'action'     => substr($action, 0, 80),
                'entity_type' => substr($entityType, 0, 60),
                'entity_id'  => $entityId,
                'ip'         => Security::clientIp(),
                'detail'     => json_encode($detail, JSON_UNESCAPED_UNICODE),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('[audit] ' . $e->getMessage());
        }
    }
}
