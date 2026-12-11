<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

final class AuditService
{
    public static function log(
        ?int $companyId,
        ?int $actorId,
        string $action,
        string $entity,
        ?int $entityId,
        array $before = [],
        array $after = []
    ): void {
        $stmt = Database::connection()->prepare(
            'INSERT INTO audit_logs(company_id,actor_user_id,action,entity_type,entity_id,before_data,after_data,ip_address,user_agent)
             VALUES(?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $companyId,
            $actorId,
            $action,
            $entity,
            $entityId,
            $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            $after ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
        ]);
    }
}
