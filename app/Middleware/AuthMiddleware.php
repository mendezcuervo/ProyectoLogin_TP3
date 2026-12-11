<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\AuthService;
use App\Helpers\ResponseHelper;

/**
 * AuthMiddleware: protección de rutas privadas y redirección según autenticación.
 */
final class AuthMiddleware {
    public static function requireAuth(AuthService $auth): void {
        if (!$auth->isAuthenticated()) {
            ResponseHelper::redirect('/login.php');
        }
    }

    public static function redirectIfAuth(AuthService $auth): void {
        if ($auth->isAuthenticated()) {
            ResponseHelper::redirect('/dashboard.php');
        }
    }
}
