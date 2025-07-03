<?php
declare(strict_types=1);

use DI\ContainerBuilder;
use App\Domain\Auth\Service\AuthService;
use App\Domain\User\Repository\UserRepository;
use App\Domain\User\Service\UserCreator;
use App\Domain\Greeting\Service\GreetingService;
use App\Domain\Health\Service\HealthCheckService;
use Psr\Container\ContainerInterface;
use App\Middleware\JwtMiddleware;
use Firebase\JWT\JWT;

return function (ContainerBuilder $containerBuilder) {
    $containerBuilder->addDefinitions([

        Swift_Mailer::class => function() {
            $host = $_ENV['MAILER_HOST'] ?? 'smtp.mailtrap.io';
            $port = intval($_ENV['MAILER_PORT']) ?? 465;
            $username = $_ENV['MAILER_USERNAME'] ?? 'test';
            $password = $_ENV['MAILER_PASSWORD'] ?? 'test';

            $transport = (new Swift_SmtpTransport($host, $port))
                ->setUsername($username)
                ->setPassword($password)
            ;

            return new Swift_Mailer($transport);
        },

        UserRepository::class => function (ContainerInterface $c) {
            return new UserRepository();
        },

        UserCreator::class => function (ContainerInterface $c) {
            return new UserCreator($c->get(UserRepository::class));
        },

        AuthService::class => function (ContainerInterface $c) {
            $jwtSecret = $_ENV['JWT_SECRET'] ?? null;

            if (empty($jwtSecret)) {
                throw new \RuntimeException('JWT_SECRET environment variable is not set or loaded!');
            }

            return new AuthService(
                $c->get(UserRepository::class),
                $jwtSecret
            );
        },

        GreetingService::class => function (ContainerInterface $c) {
            return new GreetingService();
        },

        HealthCheckService::class => function (ContainerInterface $c) {
            return new HealthCheckService();
        },

        JwtMiddleware::class => function(ContainerInterface $c) {
            $jwtSecret = $_ENV['JWT_SECRET'] ?? null;

            if (empty($jwtSecret)) {
                throw new \RuntimeException('JWT_SECRET environment variable is not set or loaded!');
            }

            return new JwtMiddleware(
                $jwtSecret,
                $c->get(UserRepository::class)
            );
        },
    ]);

};
