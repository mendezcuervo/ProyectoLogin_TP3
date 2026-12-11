<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

use App\Services\AuthService;
use App\Helpers\ResponseHelper;

$auth = new AuthService(getDb());

if ($auth->isAuthenticated()) {
    ResponseHelper::redirect('/dashboard.php');
}
ResponseHelper::redirect('/login.php');
