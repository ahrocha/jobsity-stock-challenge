<?php

declare(strict_types=1);

use App\AuthController;
use App\HelloController;
use App\HealthController;
use App\UserController;
use App\Middleware\JwtMiddleware;
use Slim\App;

return function (App $app) {
    // unprotected routes
    $app->get('/hello/{name}', HelloController::class . ':hello');
    $app->get('/health', HealthController::class . ':check');
    $app->post('/users', UserController::class . ':create');
    $app->post('/login', AuthController::class . ':login');

    // protected routes
    $app->group('', function ($group) {
        $group->get('/bye/{name}', HelloController::class . ':bye');
    })->add(new JwtMiddleware());
};
