<?php

declare(strict_types=1);

use App\Action\History\GetQueryHistoryAction;
use App\Action\Stock\GetStockQuoteAction;
use App\Domain\Auth\Service\AuthService;
use App\Domain\Email\Service\EmailService;
use App\Domain\Greeting\Service\GreetingService;
use App\Domain\Health\Service\HealthCheckService;
use App\Domain\History\Service\QueryHistoryService;
use App\Domain\Stock\Repository\StockQuoteLogRepository;
use App\Domain\Stock\Service\StockQuoteService;
use App\Domain\User\Repository\UserRepository;
use App\Domain\User\Service\UserCreator;
use App\Domain\MessageBroker\Publisher\RabbitMQPublisher;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use App\Domain\MessageBroker\Consumer\StockQuoteEmailConsumer;
use App\Middleware\JwtMiddleware;
use DI\ContainerBuilder;
use GuzzleHttp\Client as HttpClient;
use Psr\Container\ContainerInterface;

return function (ContainerBuilder $containerBuilder) {
    $containerBuilder->addDefinitions([

        Swift_Mailer::class => function () {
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

        JwtMiddleware::class => function (ContainerInterface $c) {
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
                $c->get(RabbitMQPublisher::class),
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

        AMQPStreamConnection::class => function (ContainerInterface $c) {
            $host = $_ENV['RMQ_HOST'] ?? 'localhost';
            $port = (int)($_ENV['RMQ_PORT'] ?? 5672);
            $user = $_ENV['RMQ_USERNAME'] ?? 'guest';
            $password = $_ENV['RMQ_PASSWORD'] ?? 'guest';
            $vhost = $_ENV['RMQ_VHOST'] ?? '/';

            return new AMQPStreamConnection($host, $port, $user, $password, $vhost);
        },

        RabbitMQPublisher::class => function (ContainerInterface $c) {
            $queueName = 'stock_quote_emails';
            return new RabbitMQPublisher(
                $c->get(AMQPStreamConnection::class),
                $queueName
            );
        },

        StockQuoteEmailConsumer::class => function (ContainerInterface $c) {
            $queueName = 'stock_quote_emails';
            return new StockQuoteEmailConsumer(
                $c->get(AMQPStreamConnection::class),
                $c->get(EmailService::class),
                $c->get(UserRepository::class),
                $queueName
            );
        },

    ]);
};
