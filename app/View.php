<?php
declare(strict_types=1);

namespace App;

use App\Helpers\SecurityHelper;

/**
 * View: renderiza plantillas PHP ubicadas en app/views/.
 * Las plantillas no son accesibles directamente desde el navegador
 * (quedan fuera del document root public/).
 */
final class View {
    private function __construct() {}

    public static function render(string $template, array $data = []): string {
        extract($data);
        $path = __DIR__ . '/views/' . $template . '.php';
        if (!is_file($path)) {
            return 'Vista no encontrada: ' . SecurityHelper::escape($template);
        }
        ob_start();
        require $path;
        return ob_get_clean();
    }
}
