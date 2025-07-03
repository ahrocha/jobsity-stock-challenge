<?php

declare(strict_types=1);

use App\Action\Auth\AuthLoginAction;
use App\Action\HelloController;
use App\Action\HealthController;
use App\Action\User\UserCreateAction;
use App\Middleware\JwtMiddleware;
use Slim\App;

return function (App $app) {
    // unprotected routes
    $app->get('/hello/{name}', HelloController::class . ':hello');
    $app->get('/health', HealthController::class . ':check');
    $app->post('/users', UserCreateAction::class);
    $app->post('/login', AuthLoginAction::class);

    // protected routes
    $app->group('', function ($group) {
        $group->get('/bye/{name}', HelloController::class . ':bye');
    })->add(new JwtMiddleware());
};
