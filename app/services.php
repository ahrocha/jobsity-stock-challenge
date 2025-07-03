<?php
declare(strict_types=1);

use DI\ContainerBuilder;
use App\Domain\Auth\Service\AuthService;
use App\Domain\User\Repository\UserRepository;
use App\Domain\User\Service\UserCreator;
use App\Domain\Greeting\Service\GreetingService;
use App\Domain\Health\Service\HealthCheckService;
use App\Action\Stock\GetStockQuoteAction;
use App\Domain\Stock\Service\StockQuoteService;
use App\Domain\Stock\Repository\StockQuoteLogRepository;
use App\Domain\Email\Service\EmailService;
use App\Action\History\GetQueryHistoryAction;
use App\Domain\History\Service\QueryHistoryService;
use GuzzleHttp\Client as HttpClient;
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
            $encryption = $_ENV['MAILER_ENCRYPTION'] ?? 'tls';

            $transport = (new Swift_SmtpTransport($host, $port, $encryption))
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

        StockQuoteService::class => function (ContainerInterface $c) {
            $stooqApiUrl = $_ENV['STOOQ_API_URL'];
            if (empty($stooqApiUrl)) {
                throw new \RuntimeException('STOOQ_API_URL environment variable is not set!');
            }
            return new StockQuoteService(
                $c->get(HttpClient::class),
                $c->get(StockQuoteLogRepository::class),
                $c->get(EmailService::class),
                $stooqApiUrl
            );
        },

        GetStockQuoteAction::class => function (ContainerInterface $c) {
            return new GetStockQuoteAction(
                $c->get(StockQuoteService::class)
            );
        },

        EmailService::class => function (ContainerInterface $c) {
            $senderEmail = $_ENV['MAILEN_FROM_ADDRESS'] ?? 'phpchallenge@jobsity.io';
            $senderName = $_ENV['MAILEN_FROM_NAME'] ?? 'PHP Challenge';

            return new EmailService(
                $c->get(Swift_Mailer::class),
                $senderEmail,
                $senderName
            );
        },

        QueryHistoryService::class => function (ContainerInterface $c) {
            return new QueryHistoryService(
                $c->get(StockQuoteLogRepository::class)
            );
        },

        GetQueryHistoryAction::class => function (ContainerInterface $c) {
            return new GetQueryHistoryAction(
                $c->get(QueryHistoryService::class)
            );
        },
    ]);

};
