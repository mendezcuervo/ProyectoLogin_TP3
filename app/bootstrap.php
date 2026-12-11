<?php
declare(strict_types=1);

/**
 * bootstrap.php
 * Inicializa el entorno: variables de entorno, autoload de clases,
 * configuración de sesión segura, cabeceras de seguridad y conexión PDO.
 */

/** Carga variables de entorno desde .env (no sobrescribe variables ya definidas) */
function loadEnv(string $path): void {
    if (!is_file($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (preg_match('/^"(.*)"$/', $value, $m)) {
            $value = $m[1];
        } elseif (preg_match("/^'(.*)'$/", $value, $m)) {
            $value = $m[1];
        }
        if (!isset($_ENV[$key]) && false === getenv($key)) {
            putenv(sprintf('%s=%s', $key, $value));
            $_ENV[$key] = $value;
        }
    }
}

loadEnv(__DIR__ . '/../.env');

/** Autoload PSR-4 simplificado: App\ -> app/ */
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/';
    $len = strlen($prefix);
    if (strncmp($class, $prefix, $len) !== 0) {
        return;
    }
    $relative = substr($class, $len);
    $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

/** Cabeceras de seguridad HTTP */
function applySecurityHeaders(): void {
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    $csp = "default-src 'self'; ".
           "style-src 'self' 'unsafe-inline'; ".
           "script-src 'self' 'unsafe-inline'; ".
           "img-src 'self' data:; ".
           "connect-src 'self';";
    header('Content-Security-Policy: ' . $csp);
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/** Configuración de cookies de sesión seguras */
function configureSession(): void {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    $cookieParams = [
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (int)($_ENV['SESSION_LIFETIME'] ?? 3600));
    session_set_cookie_params($cookieParams);
    session_name('app_session');
    session_start();
}

applySecurityHeaders();
configureSession();

/**
 * Conexión PDO perezosa (singleton por request).
 * Prepared statements obligatorios a través de PDO.
 */
$db = null;
function getDb(): \PDO {
    global $db;
    if ($db === null) {
        $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
        $port = (int)($_ENV['DB_PORT'] ?? 3307);
        $name = $_ENV['DB_NAME'] ?? 'login_app';
        $user = $_ENV['DB_USER'] ?? 'login_app';
        $pass = $_ENV['DB_PASS'] ?? '';
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
        $db = new \PDO($dsn, $user, $pass, [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $db;
}
