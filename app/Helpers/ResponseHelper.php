<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * ResponseHelper: mensajes flash, redirecciones y respuestas JSON.
 * Los mensajes flash evitan mostrar información sensible tras un recarga.
 */
final class ResponseHelper {
    private function __construct() {}

    public static function flash(string $key, string $message): void {
        $_SESSION['flash'][$key] = $message;
    }

    public static function getFlash(string $key): ?string {
        return $_SESSION['flash'][$key] ?? null;
    }

    public static function consumeFlash(string $key): ?string {
        $value = self::getFlash($key);
        unset($_SESSION['flash'][$key]);
        return $value;
    }

    public static function redirect(string $url): void {
        if (headers_sent()) {
            printf('<script>location.replace(%s);</script>', json_encode($url));
            exit;
        }
        header('Location: ' . $url, true, 302);
        exit;
    }

    public static function json(array $data, int $status = 200): void {
        if (headers_sent()) {
            return;
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
}
