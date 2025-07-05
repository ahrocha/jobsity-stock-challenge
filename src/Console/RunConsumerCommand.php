<?php

declare(strict_types=1);

namespace App\Console;

use App\Domain\MessageBroker\Interface\ConsumerInterface;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

class RunConsumerCommand
{
    private ConsumerInterface $consumer;
    private ?AMQPStreamConnection $connection;
    private ContainerInterface $container;
    private LoggerInterface $logger;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
        $this->consumer = $container->get(ConsumerInterface::class);
        $this->connection = $container->has(AMQPStreamConnection::class)
            ? $container->get(AMQPStreamConnection::class)
            : null;
        $this->logger = $container->get(LoggerInterface::class);
    }

    public function __invoke(): void
    {
        try {
            $this->consumer->startConsuming();
        } catch (\Throwable $e) {
            $this->logger->error('Consumer application failed', [
                'exception' => $e,
                'message' => $e->getMessage(),
            ]);
            echo "Consumer application failed. Check logs for details.\n";
            exit(1);
        } finally {
            if ($this->connection && $this->connection->isConnected()) {
                $this->connection->close();
            }
            $this->logger->info('Consumer application finished');
            echo "Consumer application finished.\n";
        }
    }
}
