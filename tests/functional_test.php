<?php
declare(strict_types=1);

/**
 * functional_test.php — Pruebas funcionales contra las clases y la base de datos.
 * Uso: php tests/functional_test.php
 *
 * Valida: hash/verificación de contraseña, CSRF, registro, correo duplicado,
 * login correcto, login con contraseña incorrecta, sesión y logout.
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Services\AuthService;
use App\Services\CsrfService;
use App\Helpers\SecurityHelper;

$passed = 0;
$failed = 0;

function ok(bool $cond, string $msg): void {
    global $passed, $failed;
    if ($cond) {
        echo "PASS: $msg\n";
        $passed++;
    } else {
        echo "FAIL: $msg\n";
        $failed++;
    }
}

$db = getDb();
$auth = new AuthService($db);

// 1. Hash y verificación de contraseña
$hash = SecurityHelper::hashPassword('Passw0rd!');
ok(password_verify('Passw0rd!', $hash), 'password_verify verifica el hash generado');
ok(!password_verify('incorrecta', $hash), 'password_verify rechaza contraseña incorrecta');

// 2. Tokens CSRF
$token = CsrfService::generate();
ok(CsrfService::validate($token), 'CSRF valida token generado en sesión');
ok(!CsrfService::validate('token_invalido'), 'CSRF rechaza token incorrecto');

// 3. Registro de usuario nuevo (nombre y apellido separados)
$email = 'funcional_' . time() . '@example.com';
$register = $auth->register('Usuario', 'Prueba', $email, 'Passw0rd!');
ok($register['success'] === true, 'Registro de usuario nuevo exitoso');
$uid = (int)$register['user_id'];

// 4. Correo duplicado
$dup = $auth->register('Usuario', 'Prueba', $email, 'Passw0rd!');
ok($dup['success'] === false && strpos($dup['errors'][0] ?? '', 'ya') !== false,
    'Rechaza correo electrónico duplicado');

// 5. Login correcto
$login = $auth->login($email, 'Passw0rd!', '127.0.0.1');
ok($login['success'] === true, 'Login con credenciales correctas');

// 6. Login con contraseña incorrecta
$badLogin = $auth->login($email, 'ContraseñaIncorrecta!', '127.0.0.1');
ok($badLogin['success'] === false, 'Rechaza login con contraseña incorrecta');

// 7. Sesión: autenticar, usuario actual y logout
$auth->authenticateUser($login['user']);
ok($auth->isAuthenticated() === true, 'Usuario autenticado en sesión');
$user = $auth->currentUser();
ok($user['first_name'] === 'Usuario', 'currentUser devuelve el nombre correcto');
ok($user['last_name'] === 'Prueba', 'currentUser devuelve el apellido correcto');
ok($user['email'] === $email, 'currentUser devuelve el correo correcto');
ok(!isset($user['password_hash']) && !isset($user['password']), 'La contraseña no se expone en la sesión');
$auth->logout();
ok($auth->isAuthenticated() === false, 'Sesión destruida tras logout');

// Limpieza del usuario de prueba
$stmt = $db->prepare('DELETE FROM users WHERE id = :id');
$stmt->execute([':id' => $uid]);

echo "\nResultado: $passed pasadas, $failed fallidas\n";
exit($failed > 0 ? 1 : 0);
