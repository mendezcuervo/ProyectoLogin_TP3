<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use App\Services\CsrfService;
use App\View;
use App\Helpers\SecurityHelper;
use App\Helpers\ResponseHelper;
use App\Middleware\AuthMiddleware;

/**
 * AuthController: acciones de autenticación (registro, login, logout, dashboard).
 * Soporta peticiones JSON (Fetch API) y envíos tradicionales de formularios
 * (Post/Redirect/Get) para evitar envíos duplicados.
 */
final class AuthController {
    private AuthService $auth;
    private CsrfService $csrf;

    public function __construct(AuthService $auth, CsrfService $csrf) {
        $this->auth = $auth;
        $this->csrf = $csrf;
    }

    private function isJsonRequest(): bool {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    private function json(array $data, int $status = 200): void {
        if (headers_sent()) {
            return;
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    public function index(): string {
        AuthMiddleware::redirectIfAuth($this->auth);
        return View::render('auth/login', ['csrf_token' => $this->csrf->get()]);
    }

    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Método no permitido.'], 405);
        }

        if (!$this->csrf->validate($_POST['csrf_token'] ?? '')) {
            $this->json(['success' => false, 'errors' => ['Token CSRF inválido.']], 400);
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $result = $this->auth->login($email, $password, SecurityHelper::clientIp());

        if ($result['success']) {
            $this->auth->authenticateUser($result['user']);
            $this->csrf->regenerate();
            $this->json(['success' => true, 'redirect' => '/dashboard.php',
                'message' => 'Bienvenido, ' . $result['user']['name'] . '.']);
        }

        $this->csrf->regenerate();
        $this->json(['success' => false, 'errors' => $result['errors']], 400);
    }

    public function register(): string {
        AuthMiddleware::redirectIfAuth($this->auth);
        return View::render('auth/register', ['csrf_token' => $this->csrf->get()]);
    }

    public function store(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Método no permitido.'], 405);
        }

        if (!$this->csrf->validate($_POST['csrf_token'] ?? '')) {
            $this->json(['success' => false, 'errors' => ['Token CSRF inválido.']], 400);
        }

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';

        if ($password !== $confirm) {
            $this->csrf->regenerate();
            $this->json(['success' => false, 'errors' => ['Las contraseñas no coinciden.']], 400);
        }

        $result = $this->auth->register($firstName, $lastName, $email, $password);

        if ($result['success']) {
            $this->csrf->regenerate();
            $this->json(['success' => true, 'redirect' => '/login.php',
                'message' => 'Registro exitoso. Verifique su correo electrónico.']);
        }

        $this->csrf->regenerate();
        $this->json(['success' => false, 'errors' => $result['errors']], 400);
    }

    public function logout(): void {
        $this->auth->logout();
        if ($this->isJsonRequest()) {
            $this->json(['success' => true, 'redirect' => '/login.php']);
        }
        ResponseHelper::flash('success', 'Sesión cerrada correctamente.');
        ResponseHelper::redirect('/login.php');
    }

    public function dashboard(): string {
        AuthMiddleware::requireAuth($this->auth);
        $user = $this->auth->currentUser();
        $verified = $this->auth->isEmailVerified();
        return View::render('auth/dashboard', [
            'user'       => $user,
            'verified'   => $verified,
            'csrf_token' => $this->csrf->get(),
        ]);
    }
}
