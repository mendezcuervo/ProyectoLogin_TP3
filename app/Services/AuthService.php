<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\SecurityHelper;
use App\Models\User;
use PDO;

/**
 * AuthService: lógica de negocio de autenticación.
 * - Registro con comprobación de correo duplicado y hash seguro.
 * - Login con rate limiting (anti fuerza bruta) y credenciales genéricas.
 * - Gestión de sesión segura (regeneración de ID, destrucción al logout).
 */
final class AuthService {
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCKOUT_MINUTES = 15;

    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function register(string $firstName, string $lastName, string $email, string $password): array {
        $result = ['success' => false, 'errors' => []];

        if (trim($firstName) === '') {
            $result['errors'][] = 'El nombre es obligatorio.';
        }
        if (trim($lastName) === '') {
            $result['errors'][] = 'El apellido es obligatorio.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $result['errors'][] = 'El correo electrónico no es válido.';
        }
        if (strlen($password) < 8) {
            $result['errors'][] = 'La contraseña debe tener al menos 8 caracteres.';
        }

        if ($result['errors']) {
            return $result;
        }

        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch() !== false) {
            $result['errors'][] = 'El correo electrónico ya está registrado.';
            return $result;
        }

        $hash = SecurityHelper::hashPassword($password);
        $token = SecurityHelper::generateToken();

        $stmt = $this->db->prepare(
            'INSERT INTO users (first_name, last_name, email, password_hash, email_verification_token)
             VALUES (:firstName, :lastName, :email, :hash, :token)'
        );
        $stmt->execute([
            ':firstName' => trim($firstName),
            ':lastName' => trim($lastName),
            ':email' => $email,
            ':hash' => $hash,
            ':token' => $token,
        ]);

        return ['success' => true, 'user_id' => (int)$this->db->lastInsertId()];
    }

    public function login(string $email, string $password, string $ip): array {
        $result = ['success' => false, 'errors' => []];

        // Rate limiting: bloqueo tras varios intentos fallidos (anti fuerza bruta).
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS fails FROM login_attempts
             WHERE email = :email AND ip_address = :ip AND success = 0
             AND attempted_at > DATE_SUB(NOW(), INTERVAL :min MINUTE)'
        );
        $stmt->execute([':email' => $email, ':ip' => $ip, ':min' => self::LOCKOUT_MINUTES]);
        $fails = (int)$stmt->fetchColumn();
        if ($fails >= self::MAX_FAILED_ATTEMPTS) {
            $result['errors'][] = 'Demasiados intentos fallidos. Intente de nuevo más tarde.';
            return $result;
        }

        $user = User::findByEmail($this->db, $email);
        $valid = $user !== null && SecurityHelper::verifyPassword($password, $user['password_hash']);

        $attempt = $this->db->prepare(
            'INSERT INTO login_attempts (email, ip_address, success) VALUES (:email, :ip, :success)'
        );
        $attempt->execute([':email' => $email, ':ip' => $ip, ':success' => $valid ? 1 : 0]);

        if (!$valid) {
            $result['errors'][] = 'Credenciales inválidas.';
            return $result;
        }

        return ['success' => true, 'user' => $user];
    }

    public function authenticateUser(array $user): void {
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_first_name'] = $user['first_name'];
        $_SESSION['user_last_name'] = $user['last_name'];
        $_SESSION['authenticated'] = true;
        $_SESSION['auth_time'] = time();
        session_regenerate_id(true);
    }

    public function logout(): void {
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        session_destroy();
    }

    public function isAuthenticated(): bool {
        return !empty($_SESSION['authenticated']) && !empty($_SESSION['user_id']);
    }

    public function currentUser(): ?array {
        if (!$this->isAuthenticated()) {
            return null;
        }
        return [
            'id'         => (int)$_SESSION['user_id'],
            'email'      => $_SESSION['user_email'],
            'first_name' => $_SESSION['user_first_name'],
            'last_name'  => $_SESSION['user_last_name'],
        ];
    }

    public function isEmailVerified(): bool {
        if (!$this->isAuthenticated()) {
            return false;
        }
        $user = User::findById($this->db, (int)$_SESSION['user_id']);
        return $user !== null && (bool)$user['email_verified'];
    }
}
