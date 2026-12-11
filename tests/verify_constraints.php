<?php
declare(strict_types=1);

/**
 * verify_constraints.php — Verifica restricciones mínimas de contraseña y correo único.
 * Uso: php tests/verify_constraints.php
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Services\AuthService;

$auth = new AuthService(getDb());
$passed = 0;
$failed = 0;

function ok(bool $cond, string $msg): void {
    global $passed, $failed;
    echo ($cond ? 'PASS: ' : 'FAIL: ') . $msg . "\n";
    if ($cond) $passed++; else $failed++;
}

// 1. Contraseña corta (< 8) debe rechazarse
$r = $auth->register('Juan', 'Pérez', 'short_' . time() . '@example.com', '1234567');
ok($r['success'] === false, 'Contraseña de 7 caracteres rechazada');

// 2. Contraseña de exactamente 8 caracteres debe aceptarse
$email = 'eight_' . time() . '@example.com';
$r = $auth->register('Ana', 'López', $email, '12345678');
ok($r['success'] === true, 'Contraseña de 8 caracteres aceptada');

// 3. Correo duplicado debe rechazarse
$r = $auth->register('Otro', 'Usuario', $email, '12345678');
ok($r['success'] === false, 'Correo duplicado rechazado');

// Limpieza
$db = getDb();
$stmt = $db->prepare('DELETE FROM users WHERE email = :email');
$stmt->execute([':email' => $email]);

echo "\nResultado: $passed pasadas, $failed fallidas\n";
exit($failed > 0 ? 1 : 0);
