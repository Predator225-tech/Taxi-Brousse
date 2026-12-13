<?php

declare(strict_types=1);

namespace App\Utils;

use PDO;

/**
 * Enregistre les actions sensibles dans la table audit_logs.
 * Ne jamais passer de mot de passe ni de jeton secret dans $details.
 */
class AuditLogger
{
    public static function log(
        PDO $db,
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        string $details = ''
    ): void {
        try {
            $stmt = $db->prepare(
                'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details)
                 VALUES (:user_id, :action, :entity_type, :entity_id, :details)'
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':entity_type' => $entityType,
                ':entity_id' => $entityId,
                ':details' => $details !== '' ? $details : null,
            ]);
        } catch (\Throwable $e) {
            // Ne jamais bloquer une action métier si la table audit_logs est absente en test isolé
        }
    }
}

