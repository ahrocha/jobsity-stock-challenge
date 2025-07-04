<?php

declare(strict_types=1);

namespace App\Domain\MessageBroker\Publisher;

use App\Domain\MessageBroker\Interface\PublisherInterface;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class RabbitMQPublisher implements PublisherInterface
{
    private AMQPStreamConnection $connection;
    private string $defaultQueueName;
    private LoggerInterface $logger;

    public function __construct(AMQPStreamConnection $connection, string $queueName, LoggerInterface $logger = null)
    {
        $this->connection = $connection;
        $this->defaultQueueName = $queueName;
        $this->logger = $logger;
    }

    /**
     * @param array $data
     * @param string|null $routingKey
     * @throws RuntimeException
     */
    public function publish(array $data, ?string $routingKey = null): void
    {
        $queueName = $routingKey ?? $this->defaultQueueName;

        try {
            $channel = $this->connection->channel();

            $channel->queue_declare(
                $queueName,
                false, // passive
                true,  // durable
                false, // exclusive
                false  // auto_delete
            );

            $msg = new AMQPMessage(
                json_encode($data),
                ['content_type' => 'application/json', 'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]
            );

            $channel->basic_publish($msg, '', $queueName);

            $channel->close();
        } catch (\Throwable $e) {
            throw new RuntimeException(sprintf('Failed to publish message to RabbitMQ: %s', $e->getMessage()), 0, $e);
        }
        $this->logger?->info('Message published to RabbitMQ', [
            'queue' => $queueName,
            'data' => $data
        ]);
    }

    public function __destruct()
    {
        if ($this->connection->isConnected()) {
            $this->connection->close();
        }
    }
}
