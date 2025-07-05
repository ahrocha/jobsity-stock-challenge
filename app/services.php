<?php

declare(strict_types=1);

use App\Action\History\GetQueryHistoryAction;
use App\Action\Stock\GetStockQuoteAction;
use App\Application\Command\SendStockQuoteEmailCommand;
use App\Console\RunConsumerCommand;
use App\Domain\Auth\Service\AuthService;
use App\Domain\Email\Factory\StockQuoteEmailMessageFactory;
use App\Domain\Email\Interface\EmailMessageFactoryInterface;
use App\Domain\Email\Service\EmailSender;
use App\Domain\Greeting\Service\GreetingService;
use App\Domain\Health\Service\HealthCheckService;
use App\Domain\History\Service\QueryHistoryService;
use App\Domain\MessageBroker\Consumer\RabbitMQConsumer;
use App\Domain\MessageBroker\Interface\ConsumerInterface;
use App\Domain\MessageBroker\Interface\PublisherInterface;
use App\Domain\MessageBroker\Publisher\RabbitMQPublisher;
use App\Domain\Stock\Client\StooqApiClient;
use App\Domain\Stock\Mapper\StooqCsvToStockQuoteMapper;
use App\Domain\Stock\Repository\StockQuoteLogRepository;
use App\Domain\Stock\Service\StockQuoteService;
use App\Domain\User\Repository\UserRepository;
use App\Domain\User\Service\UserCreator;
use App\Middleware\JwtMiddleware;
use DI\ContainerBuilder;
use GuzzleHttp\Client as HttpClient;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

return function (ContainerBuilder $containerBuilder) {
    $containerBuilder->addDefinitions([

        // Infrastructure
        AMQPStreamConnection::class => function () {
            $host = $_ENV['RMQ_HOST'] ?? 'localhost';
            $port = (int)($_ENV['RMQ_PORT'] ?? 5672);
            $user = $_ENV['RMQ_USERNAME'] ?? 'guest';
            $password = $_ENV['RMQ_PASSWORD'] ?? 'guest';
            $vhost = $_ENV['RMQ_VHOST'] ?? '/';
            return new AMQPStreamConnection($host, $port, $user, $password, $vhost);
        },

        LoggerInterface::class => function () {
            $env = $_ENV['ENV'] ?? 'dev';
            if ($env === 'test') {
                return new NullLogger();
            }

            $logger = new Logger('app');
            try {
                $logger->pushHandler(new StreamHandler('php://stderr', Logger::DEBUG));
            } catch (\Exception $e) {
                error_log('Failed to configure Monolog: '.$e->getMessage());
                $logger->pushHandler(new StreamHandler('php://stderr', Logger::WARNING));
            }
            return $logger;
        },

        Swift_Mailer::class => function () {
            $transport = (new Swift_SmtpTransport(
                $_ENV['MAILER_HOST'] ?? 'smtp.mailtrap.io',
                intval($_ENV['MAILER_PORT']) ?? 465,
                $_ENV['MAILER_ENCRYPTION'] ?? 'tls'
            ))
                ->setUsername($_ENV['MAILER_USERNAME'] ?? 'test')
                ->setPassword($_ENV['MAILER_PASSWORD'] ?? 'test');
            return new Swift_Mailer($transport);
        },

        HttpClient::class => fn () => new HttpClient(),

        // Repositories
        UserRepository::class => fn () => new UserRepository(),

        StockQuoteLogRepository::class => fn () => new StockQuoteLogRepository(),

        // Mappers
        StooqCsvToStockQuoteMapper::class => fn () => new StooqCsvToStockQuoteMapper(),

        // Clients
        StooqApiClient::class => function (ContainerInterface $c) {
            $url = $_ENV['STOOQ_API_URL'] ?? '';
            if (empty($url)) {
                throw new \RuntimeException('STOOQ_API_URL is not set!');
            }
            return new StooqApiClient(
                $c->get(HttpClient::class),
                $c->get(StooqCsvToStockQuoteMapper::class),
                $url
            );
        },

        // Email
        EmailSender::class => fn (ContainerInterface $c) => new EmailSender(
            $c->get(Swift_Mailer::class),
            $c->get(LoggerInterface::class)
        ),

        EmailMessageFactoryInterface::class => fn () => new StockQuoteEmailMessageFactory(
            $_ENV['MAILER_FROM_ADDRESS'] ?? 'phpchallenge@jobsity.io',
            $_ENV['MAILER_FROM_NAME'] ?? 'PHP Challenge'
        ),

        // Services
        AuthService::class => fn (ContainerInterface $c) => new AuthService(
            $c->get(UserRepository::class),
            $_ENV['JWT_SECRET'] ?? throw new \RuntimeException('JWT_SECRET not set'),
            $c->get(LoggerInterface::class)
        ),

        GreetingService::class => fn () => new GreetingService(),

        HealthCheckService::class => fn (ContainerInterface $c) => new HealthCheckService(
            $c->get(LoggerInterface::class)
        ),

        JwtMiddleware::class => fn (ContainerInterface $c) => new JwtMiddleware(
            $_ENV['JWT_SECRET'] ?? throw new \RuntimeException('JWT_SECRET not set'),
            $c->get(UserRepository::class)
        ),

        UserCreator::class => fn (ContainerInterface $c) => new UserCreator(
            $c->get(UserRepository::class),
            $c->get(LoggerInterface::class)
        ),

        QueryHistoryService::class => fn (ContainerInterface $c) => new QueryHistoryService(
            $c->get(StockQuoteLogRepository::class)
        ),

        StockQuoteService::class => fn (ContainerInterface $c) => new StockQuoteService(
            $c->get(StooqApiClient::class),
            $c->get(StockQuoteLogRepository::class),
            $c->get(EmailSender::class),
            $c->get(PublisherInterface::class),
            $c->get(EmailMessageFactoryInterface::class),
            $c->get(LoggerInterface::class)
        ),

        // Message Broker
        PublisherInterface::class => function (ContainerInterface $c) {
            if (filter_var($_ENV['RMQ_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOLEAN)) {
                return new RabbitMQPublisher(
                    $c->get(AMQPStreamConnection::class),
                    'command_queue',
                    $c->get(LoggerInterface::class)
                );
            }
            return new class() implements PublisherInterface {
                public function publish(array $data, ?string $routingKey = null): void
                {
                    error_log('RabbitMQ disabled. Message: '.json_encode($data));
                }
            };
        },

        ConsumerInterface::class => function (ContainerInterface $c) {
            if (filter_var($_ENV['RMQ_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOLEAN)) {
                return new RabbitMQConsumer(
                    $c->get(AMQPStreamConnection::class),
                    $c,
                    'command_queue',
                    $c->get(LoggerInterface::class)
                );
            }
            return new class() implements ConsumerInterface {
                public function publish(array $data, ?string $routingKey = null): void
                {
                    error_log('RabbitMQ disabled. Message: '.json_encode($data));
                }
            };
        },

        // Commands
        RunConsumerCommand::class => fn (ContainerInterface $c) => new RunConsumerCommand(
            $c,
            $c->get(LoggerInterface::class)
        ),

        SendStockQuoteEmailCommand::class => fn (ContainerInterface $c) => new SendStockQuoteEmailCommand(
            $c->get(EmailSender::class),
            $c->get(UserRepository::class),
            $c->get(EmailMessageFactoryInterface::class),
            $c->get(LoggerInterface::class)
        ),

        // Actions
        GetStockQuoteAction::class => fn (ContainerInterface $c) => new GetStockQuoteAction(
            $c->get(StockQuoteService::class)
        ),

        GetQueryHistoryAction::class => fn (ContainerInterface $c) => new GetQueryHistoryAction(
            $c->get(QueryHistoryService::class)
        ),
    ]);
};
