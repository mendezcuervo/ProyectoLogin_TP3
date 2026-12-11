<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * SecurityHelper: utilidades de seguridad criptográfica y contextual.
 * - Hash/verificación de contraseñas (Argon2id preferido, Bcrypt fallback).
 * - Escape contextual para prevenir XSS.
 * - Generación de tokens criptográficamente seguros.
 */
final class SecurityHelper {
    private function __construct() {}

    public static function hashPassword(string $password): string {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $hash = password_hash($password, $algo);
        if ($hash === false) {
            throw new \RuntimeException('No se pudo hashear la contraseña.');
        }
        return $hash;
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    public static function escape(string $value): string {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public static function generateToken(int $length = 32): string {
        return bin2hex(random_bytes($length));
    }

    public static function clientIp(): string {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public static function isHttps(): bool {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    }
}
