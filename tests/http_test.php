<?php
declare(strict_types=1);

/**
 * http_test.php — Pruebas HTTP reales contra el servidor embebido (localhost:8000).
 * Valida el flujo completo de autenticación mediante cURL.
 */

$passed = 0;
$failed = 0;
$cookieFile = tempnam(sys_get_temp_dir(), 'authapp_');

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

function http(string $method, string $url, array $fields = null, bool $json = true): array {
    global $cookieFile;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost:8000' . $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $headers = [];
    if ($json) {
        $headers[] = 'Accept: application/json';
        $headers[] = 'X-Requested-With: XMLHttpRequest';
    }
    if ($method === 'POST' && $fields !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $body ?? ''];
}

function csrfToken(string $html): ?string {
    if (preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    return null;
}

// 1. GET / redirige a login (no autenticado)
[$c, $b] = http('GET', '/');
ok($c === 302 && strpos($b, 'login.php') !== false, 'GET / redirige a login cuando no autenticado');

// 2. GET /login.php muestra el formulario
[$c, $b] = http('GET', '/login.php');
ok($c === 200 && stripos($b, 'Iniciar sesión') !== false, 'GET /login.php devuelve el formulario (200)');

// 3. GET /dashboard.php sin autenticación redirige a login
[$c, $b] = http('GET', '/dashboard.php');
ok($c === 302, 'GET /dashboard.php sin sesión redirige (302)');

// 4. CSRF: login sin token es rechazado
[$c, $b] = http('POST', '/login.php', ['email' => 'demo@example.com', 'password' => 'DemoPass123!']);
ok($c === 400 && strpos($b, 'CSRF') !== false, 'CSRF rechaza login sin token');

// 5. Login válido: obtener token, luego postear credenciales correctas
[$c, $html] = http('GET', '/login.php');
$token = csrfToken($html);
ok($token !== null, 'Se extrae el token CSRF del formulario de login');
[$c, $b] = http('POST', '/login.php', ['csrf_token' => $token, 'email' => 'demo@example.com', 'password' => 'DemoPass123!']);
$data = json_decode($b, true);
ok($c === 200 && $data['success'] === true, 'Login correcto devuelve JSON success');
ok(isset($data['redirect']) && $data['redirect'] === '/dashboard.php', 'Login redirige a /dashboard.php');

// 6. GET /dashboard.php con sesión activa
[$c, $b] = http('GET', '/dashboard.php');
ok($c === 200 && stripos($b, 'Panel de control') !== false, 'GET /dashboard.php accesible tras login (200)');

// 7. Registro: obtener token y crear usuario nuevo
[$c, $html] = http('GET', '/register.php');
$token = csrfToken($html);
ok($token !== null, 'Se extrae el token CSRF del formulario de registro');
$newEmail = 'http_' . time() . '@example.com';
[$c, $b] = http('POST', '/register.php', [
    'csrf_token' => $token,
    'name' => 'HTTP Test',
    'email' => $newEmail,
    'password' => 'Passw0rd!',
    'password_confirm' => 'Passw0rd!',
]);
$data = json_decode($b, true);
ok($c === 200 && $data['success'] === true, 'Registro nuevo devuelve JSON success');

// 8. Correo duplicado en registro
[$c, $html] = http('GET', '/register.php');
$token = csrfToken($html);
[$c, $b] = http('POST', '/register.php', [
    'csrf_token' => $token,
    'name' => 'Dup',
    'email' => 'demo@example.com',
    'password' => 'Passw0rd!',
    'password_confirm' => 'Passw0rd!',
]);
$data = json_decode($b, true);
ok($c === 400 && $data['success'] === false, 'Registro rechaza correo duplicado');

// 9. Login con contraseña incorrecta
[$c, $html] = http('GET', '/login.php');
$token = csrfToken($html);
[$c, $b] = http('POST', '/login.php', ['csrf_token' => $token, 'email' => 'demo@example.com', 'password' => 'mal']);
$data = json_decode($b, true);
ok($c === 400 && $data['success'] === false, 'Login rechaza contraseña incorrecta');

// 10. Logout
[$c, $html] = http('GET', '/dashboard.php');
$token = csrfToken($html);
[$c, $b] = http('POST', '/logout.php', ['csrf_token' => $token]);
$data = json_decode($b, true);
ok($c === 200 && $data['success'] === true, 'Logout devuelve JSON success');

// 11. Tras logout, dashboard protegido
[$c, $b] = http('GET', '/dashboard.php');
ok($c === 302, 'Tras logout, /dashboard.php redirige a login (302)');

// 12. Archivos internos no expuestos (app/ fuera de public)
[$c, $b] = http('GET', '/app/bootstrap.php');
ok($c === 404, '/app/bootstrap.php no es accesible desde el navegador (404)');

@unlink($cookieFile);

echo "\nResultado HTTP: $passed pasadas, $failed fallidas\n";
exit($failed > 0 ? 1 : 0);
