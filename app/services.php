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
            return new UserCreator(
                $c->get(UserRepository::class),
                $c->get(LoggerInterface::class)
            );
        },

        AuthService::class => function (ContainerInterface $c) {
            $jwtSecret = $_ENV['JWT_SECRET'] ?? null;

            if (empty($jwtSecret)) {
                throw new \RuntimeException('JWT_SECRET environment variable is not set or loaded!');
            }

            return new AuthService(
                $c->get(UserRepository::class),
                $jwtSecret,
                $c->get(LoggerInterface::class)
            );
        },

        GreetingService::class => function (ContainerInterface $c) {
            return new GreetingService();
        },

        HealthCheckService::class => function (ContainerInterface $c) {
            return new HealthCheckService($c->get(LoggerInterface::class));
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

        EmailSender::class => function (ContainerInterface $c) {
            return new EmailSender($c->get(Swift_Mailer::class), $c->get(LoggerInterface::class));
        },

        EmailMessageFactoryInterface::class => function (ContainerInterface $c) {
            $fromAddress = $_ENV['MAIL_FROM_ADDRESS'] ?? 'phpchallenge@jobsity.io';
            $fromName = $_ENV['MAIL_FROM_NAME'] ?? 'PHP Challenge';
            return new StockQuoteEmailMessageFactory($fromAddress, $fromName);
        },

        StooqCsvToStockQuoteMapper::class => function (ContainerInterface $c) {
            return new StooqCsvToStockQuoteMapper();
        },

        StooqApiClient::class => function (ContainerInterface $c) {
            $stooqApiUrl = $_ENV['STOOQ_API_URL'];
            if (empty($stooqApiUrl)) {
                throw new \RuntimeException('STOOQ_API_URL environment variable is not set!');
            }
            return new StooqApiClient(
                $c->get(HttpClient::class),
                $c->get(StooqCsvToStockQuoteMapper::class),
                $stooqApiUrl
            );
        },

        StockQuoteService::class => function (ContainerInterface $c) {
            return new StockQuoteService(
                $c->get(StooqApiClient::class),
                $c->get(StockQuoteLogRepository::class),
                $c->get(EmailSender::class),
                $c->get(PublisherInterface::class),
                $c->get(EmailMessageFactoryInterface::class),
                $c->get(LoggerInterface::class)
            );
        },

        GetStockQuoteAction::class => function (ContainerInterface $c) {
            return new GetStockQuoteAction(
                $c->get(StockQuoteService::class)
            );
        },

        EmailSender::class => function (ContainerInterface $c) {
            $senderEmail = $_ENV['MAILEN_FROM_ADDRESS'] ?? 'phpchallenge@jobsity.io';
            $senderName = $_ENV['MAILEN_FROM_NAME'] ?? 'PHP Challenge';

            return new EmailSender(
                $c->get(Swift_Mailer::class),
                $senderEmail,
                $senderName,
                $c->get(LoggerInterface::class)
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

        PublisherInterface::class => function (ContainerInterface $c) {
            $rmqEnabled = filter_var($_ENV['RMQ_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
            $queueName = 'command_queue';

            if ($rmqEnabled) {
                return new RabbitMQPublisher(
                    $c->get(AMQPStreamConnection::class),
                    $queueName,
                    $c->get(LoggerInterface::class)
                );
            } else {
                return new class() implements PublisherInterface {
                    public function publish(array $data, ?string $routingKey = null): void
                    {
                        // NoOp implementation for when queue is not enabled
                        error_log('Message publishing is disabled (RabbitMQ not enabled). Message: '.json_encode($data));
                    }
                };
            }
        },

        ConsumerInterface::class => function (ContainerInterface $c) {
            $rmqEnabled = filter_var($_ENV['RMQ_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
            $queueName = 'command_queue';

            if ($rmqEnabled) {
                return new RabbitMQConsumer(
                    $c->get(AMQPStreamConnection::class),
                    $c,
                    $queueName,
                    $c->get(LoggerInterface::class)
                );
            } else {
                return new class() implements ConsumerInterface {
                    public function publish(array $data, ?string $routingKey = null): void
                    {
                        // NoOp implementation for when queue is not enabled
                        error_log('Message publishing is disabled (RabbitMQ not enabled). Message: '.json_encode($data));
                    }
                };
            }
        },

        RunConsumerCommand::class => function (ContainerInterface $c) {
            return new RunConsumerCommand(
                $c,
                $c->get(LoggerInterface::class)
            );
        },

        SendStockQuoteEmailCommand::class => function (ContainerInterface $c) {
            return new SendStockQuoteEmailCommand(
                $c->get(EmailSender::class),
                $c->get(App\Domain\User\Repository\UserRepository::class),
                $c->get(EmailMessageFactoryInterface::class),
                $c->get(LoggerInterface::class)
            );
        },

        LoggerInterface::class => function (ContainerInterface $c) {
            $env = $_ENV['ENV'] ?? 'dev';
            if ($env === 'test') {
                return new NullLogger();
            }

            $logger = new Logger('app');

            $logFile = 'php://stderr';
            $logLevel = Logger::DEBUG;

            try {
                $handler = new StreamHandler($logFile, $logLevel);
                $logger->pushHandler($handler);
            } catch (\Exception $e) {
                error_log('Failed to configure Monolog file handler: '.$e->getMessage());
                $logger->pushHandler(new StreamHandler('php://stderr', Logger::WARNING));
            }

            return $logger;
        },
    ]);
};
