<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

use App\Controllers\AuthController;
use App\Services\AuthService;
use App\Services\CsrfService;

$auth = new AuthService(getDb());
$csrf = new CsrfService();
$ctrl = new AuthController($auth, $csrf);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ctrl->store();
}

echo $ctrl->register();
