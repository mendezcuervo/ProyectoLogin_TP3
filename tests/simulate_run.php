<?php
declare(strict_types=1);

/**
 * simulate_run.php — Pruebas simuladas contra los endpoints públicos.
 * Obtiene un token CSRF fresco antes de cada POST (como haría un navegador).
 */

$passed = 0;
$failed = 0;
$cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'authapp_session.cookie';
@unlink($cookieFile);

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

function run(string $endpoint, array $post = []): array {
    global $cookieFile;
    $args = [$endpoint];
    foreach ($post as $k => $v) {
        $args[] = $k . '=' . ($v === null ? '' : escapeshellarg((string)$v));
    }
    $cmd = '"C:\xampp\php\php.exe" tests/simulate.php ' . implode(' ', $args);
    $out = shell_exec($cmd) ?? '';
    $parts = preg_split('/\n===BODY===\n/', $out, 2);
    $headPart = $parts[0] ?? '';
    $rest = $parts[1] ?? '';
    $sessionParts = preg_split('/\n===SESSION===\n/', $rest, 2);
    $body = $sessionParts[0] ?? '';
    $sessionTail = $sessionParts[1] ?? '';
    $headers = [];
    if (preg_match('/===HEADERS===\n(.*)/s', $headPart, $m)) {
        $headers = explode("\n", trim($m[1]));
    }
    $session = [];
    if (preg_match('/csrf_token: (.*)/', $sessionTail, $cm)) {
        $session['csrf_token'] = trim($cm[1]);
    }
    return ['headers' => $headers, 'body' => $body, 'session' => $session];
}

function headerValue(array $headers, string $name): ?string {
    foreach ($headers as $h) {
        if (stripos($h, $name . ':') === 0) {
            return trim(substr($h, strlen($name) + 1));
        }
    }
    return null;
}

function persistSessionId(array $headers): void {
    global $cookieFile;
    foreach ($headers as $h) {
        if (stripos($h, 'Set-Cookie: PHPSESSID=') === 0) {
            if (preg_match('/^Set-Cookie:\s*PHPSESSID=([^;]+)/i', $h, $m)) {
                file_put_contents($cookieFile, $m[1]);
                return;
            }
        }
    }
}

function freshToken(string $endpoint): ?string {
    $r = run($endpoint);
    persistSessionId($r['headers']);
    if (preg_match('/name="csrf_token" value="([^"]+)"/', $r['body'], $m)) {
        return $m[1];
    }
    return null;
}

function assertJson(array $r, bool $expectSuccess, string $msg): void {
    global $passed, $failed;
    $data = json_decode($r['body'], true);
    $body = $r['body'];
    $sessTok = $r['session']['csrf_token'] ?? '(none)';
    if ($expectSuccess) {
        $cond = $data !== null && $data['success'] === true;
        if (!$cond) {
            echo "   DEBUG body: $body | session_csrf: $sessTok\n";
        }
        ok($cond, $msg);
    } else {
        $cond = $data !== null && $data['success'] === false;
        if (!$cond) {
            echo "   DEBUG body: $body | session_csrf: $sessTok\n";
        }
        ok($cond, $msg);
    }
}

function assertRedirect(array $r, string $url, string $msg): void {
    $loc = headerValue($r['headers'], 'Location');
    if ($loc !== $url) {
        echo "   DEBUG location: " . var_export($loc, true) . "\n";
    }
    ok($loc === $url, $msg);
}

// 1. GET / redirige a login (no autenticado)
$r = run('index');
assertRedirect($r, '/login.php', 'GET / redirige a /login.php (no autenticado)');

// 2. Login con contraseña incorrecta (token fresco)
$token = freshToken('login');
ok($token !== null, 'Token CSRF obtenido del formulario de login');
$r = run('login', ['csrf_token' => $token, 'email' => 'demo@example.com', 'password' => 'mal']);
assertJson($r, false, 'Login rechaza contraseña incorrecta (JSON)');

// 3. Login con credenciales correctas (token fresco tras el intento anterior)
$token = freshToken('login');
$r = run('login', ['csrf_token' => $token, 'email' => 'demo@example.com', 'password' => 'DemoPass123!']);
assertJson($r, true, 'Login correcto devuelve JSON success');
assertRedirect($r, '/dashboard.php', 'Login redirige a /dashboard.php');
persistSessionId($r['headers']);

// 4. GET /dashboard.php autenticado
$r = run('dashboard');
ok(stripos($r['body'], 'Panel de control') !== false, 'GET /dashboard.php accesible tras login');
ok(stripos($r['body'], 'demo@example.com') !== false, 'Dashboard muestra el correo del usuario');

// 5. Registro de usuario nuevo (token fresco)
$token = freshToken('register');
ok($token !== null, 'Token CSRF obtenido del formulario de registro');
$newEmail = 'sim_' . time() . '@example.com';
$r = run('register', [
    'csrf_token' => $token,
    'name' => 'Sim Test',
    'email' => $newEmail,
    'password' => 'Passw0rd!',
    'password_confirm' => 'Passw0rd!',
]);
assertJson($r, true, 'Registro nuevo devuelve JSON success');

// 6. Registro con correo duplicado (token fresco)
$token = freshToken('register');
$r = run('register', [
    'csrf_token' => $token,
    'name' => 'Dup',
    'email' => 'demo@example.com',
    'password' => 'Passw0rd!',
    'password_confirm' => 'Passw0rd!',
]);
assertJson($r, false, 'Registro rechaza correo duplicado');

// 7. Logout (token fresco del dashboard)
$token = freshToken('dashboard');
$r = run('logout', ['csrf_token' => $token]);
assertJson($r, true, 'Logout devuelve JSON success');
persistSessionId($r['headers']);

// 8. Tras logout, dashboard protegido
$r = run('dashboard');
assertRedirect($r, '/login.php', 'Tras logout, /dashboard.php redirige a login');

echo "\nResultado simulado: $passed pasadas, $failed fallidas\n";
exit($failed > 0 ? 1 : 0);
