<?php

declare(strict_types=1);

use App\HelloController;
use App\HealthController;
use Slim\App;

return function (App $app) {
    // unprotected routes
    $app->get('/hello/{name}', HelloController::class . ':hello');
    $app->get('/health', HealthController::class . ':check');

    // protected routes
    $app->get('/bye/{name}', HelloController::class . ':bye');
};
