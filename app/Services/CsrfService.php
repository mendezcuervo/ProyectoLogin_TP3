<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\SecurityHelper;

/**
 * CsrfService: generación y validación de tokens CSRF almacenados en sesión.
 * Se valida en cada petición POST para proteger contra falsificación de peticiones.
 */
final class CsrfService {
    private const SESSION_KEY = 'csrf_token';

    public static function generate(): string {
        $token = SecurityHelper::generateToken();
        $_SESSION[self::SESSION_KEY] = $token;
        return $token;
    }

    public static function get(): string {
        if (empty($_SESSION[self::SESSION_KEY])) {
            return self::generate();
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function validate(string $token): bool {
        if ($token === '' || empty($_SESSION[self::SESSION_KEY])) {
            return false;
        }
        return hash_equals($_SESSION[self::SESSION_KEY], $token);
    }

    public static function regenerate(): void {
        $_SESSION[self::SESSION_KEY] = SecurityHelper::generateToken();
    }
}
