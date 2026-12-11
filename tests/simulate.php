<?php
declare(strict_types=1);

/**
 * simulate.php — Invoca un punto de entrada público simulando una petición HTTP.
 * Uso: php tests/simulate.php <endpoint> [clave=valor ...]
 * Endpoints: index, login, register, dashboard, logout
 * Lee la cookie de sesión de sys_get_temp_dir()/authapp_session.cookie si existe,
 * para mantener la sesión entre invocaciones separadas.
 */

$endpoint = $argv[1] ?? 'login';
$post = [];
for ($i = 2; $i < $argc; $i++) {
    if (str_contains($argv[$i], '=')) {
        [$k, $v] = explode('=', $argv[$i], 2);
        $post[$k] = $v;
    }
}

$cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'authapp_session.cookie';
if (is_file($cookieFile)) {
    $sid = trim(file_get_contents($cookieFile));
    if ($sid !== '') {
        $_COOKIE['PHPSESSID'] = $sid;
    }
}

$_SERVER['REQUEST_METHOD'] = $post ? 'POST' : 'GET';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST = $post;

$base = __DIR__ . '/../public';
$map = [
    'index'    => 'index.php',
    'login'    => 'login.php',
    'register' => 'register.php',
    'dashboard'=> 'dashboard.php',
    'logout'   => 'logout.php',
];
$file = $map[$endpoint] ?? 'login.php';

ob_start();
register_shutdown_function(function () {
    $headers = headers_list();
    $body = ob_get_clean();
    echo "===HEADERS===\n";
    foreach ($headers as $h) {
        echo $h . "\n";
    }
    echo "===BODY===\n";
    echo $body;
    echo "===SESSION===\n";
    echo "csrf_token: " . ($_SESSION['csrf_token'] ?? '(none)') . "\n";
    echo "authenticated: " . ((!empty($_SESSION['authenticated'])) ? '1' : '0') . "\n";
});

require $base . DIRECTORY_SEPARATOR . $file;
