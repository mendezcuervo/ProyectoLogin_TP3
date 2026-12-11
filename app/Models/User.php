<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * User: operaciones de acceso a datos sobre la tabla users.
 * Todas las consultas son preparadas mediante PDO.
 */
final class User {
    private function __construct() {}

    public static function findByEmail(PDO $db, string $email): ?array {
        $stmt = $db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public static function findById(PDO $db, int $id): ?array {
        $stmt = $db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public static function markEmailVerified(PDO $db, int $id): bool {
        $stmt = $db->prepare(
            'UPDATE users SET email_verified = 1, email_verified_at = NOW(), email_verification_token = NULL WHERE id = :id'
        );
        return $stmt->execute([':id' => $id]);
    }
}
