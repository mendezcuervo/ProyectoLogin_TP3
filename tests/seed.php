<?php
declare(strict_types=1);

/**
 * seed.php — Crea el usuario de prueba en la base de datos.
 * Uso: php tests/seed.php
 *
 * El usuario de prueba se crea con contraseña hasheada (nunca en texto plano)
 * y el correo marcado como verificado.
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Services\AuthService;

$auth = new AuthService(getDb());

$result = $auth->register('Demo', 'Usuario', 'demo@example.com', 'DemoPass123!');

if ($result['success']) {
    echo "Usuario de prueba creado correctamente.\n";
    echo "  Nombre:     Demo\n";
    echo "  Apellido:   Usuario\n";
    echo "  Correo:     demo@example.com\n";
    echo "  Contraseña: DemoPass123!\n";
} else {
    echo "El usuario ya existe o no se pudo crear: " . ($result['errors'][0] ?? 'desconocido') . "\n";
}
