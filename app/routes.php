<?php

declare(strict_types=1);

use App\Action\Auth\AuthLoginAction;
use App\Action\Greeting\ByeAction;
use App\Action\Health\HealthCheckAction;
use App\Action\Greeting\HelloAction;
use App\Action\History\GetQueryHistoryAction;
use App\Action\User\UserCreateAction;
use App\Action\User\UserProfileViewAction;
use App\Action\Stock\GetStockQuoteAction;
use App\Middleware\JwtMiddleware;
use Slim\App;

return function (App $app) {
    // unprotected routes
    $app->get('/hello/{name}', HelloAction::class);
    $app->get('/health', HealthCheckAction::class);
    $app->post('/users', UserCreateAction::class);
    $app->post('/login', AuthLoginAction::class);

    // protected routes
    $app->group('', function ($group) {
        $group->get('/bye/{name}', ByeAction::class);
        $group->get('/profile', UserProfileViewAction::class);
        $group->get('/stock', GetStockQuoteAction::class);
        $group->get('/history', GetQueryHistoryAction::class);
    })->add(JwtMiddleware::class);
};
