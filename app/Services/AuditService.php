<?php

namespace App\Services;

use App\Core\Database;

class AuditService
{
    public function log(string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
    {
        $actorId = $_SESSION['user']['id'] ?? null;
        $actorName = $_SESSION['user']['full_name'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        $stmt = Database::connection()->prepare(
            'INSERT INTO audit_logs (actor_user_id, actor_name, action, entity_type, entity_id, details, ip_address, created_at)
             VALUES (:actor_user_id, :actor_name, :action, :entity_type, :entity_id, :details, :ip_address, NOW())'
        );
        $stmt->execute([
            'actor_user_id' => $actorId,
            'actor_name' => $actorName,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details,
            'ip_address' => $ip,
        ]);
    }
}
