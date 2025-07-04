<?php

declare(strict_types=1);

namespace App\Console;

use App\Domain\MessageBroker\Consumer\StockQuoteEmailConsumer;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use Psr\Container\ContainerInterface;

class StockQuoteEmailConsumerCommand
{
    private StockQuoteEmailConsumer $consumer;
    private ?AMQPStreamConnection $connection;
    private ContainerInterface $container;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
        $this->consumer = $container->get(StockQuoteEmailConsumer::class);
        $this->connection = $container->has(AMQPStreamConnection::class)
            ? $container->get(AMQPStreamConnection::class)
            : null;
    }

    public function __invoke(): void
    {
        try {
            $this->consumer->startConsuming();
        } catch (\Throwable $e) {
            error_log("Consumer application failed: " . $e->getMessage());
            echo "Consumer application failed. Check logs for details.\n";
            exit(1);
        } finally {
            if ($this->connection && $this->connection->isConnected()) {
                $this->connection->close();
            }
        }
    }
}
