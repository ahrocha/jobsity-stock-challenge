<?php

declare(strict_types=1);

namespace App\Domain\MessageBroker\Publisher;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use RuntimeException;

final class RabbitMQPublisher
{
    private AMQPStreamConnection $connection;
    private string $queueName;

    public function __construct(AMQPStreamConnection $connection, string $queueName)
    {
        $this->connection = $connection;
        $this->queueName = $queueName;
    }

    /**
     * @param array $data
     * @throws RuntimeException
     */
    public function publish(array $data): void
    {
        try {
            $channel = $this->connection->channel();

            $channel->queue_declare(
                $this->queueName,
                false, // passive
                true,  // durable
                false, // exclusive
                false  // auto_delete
            );

            $msg = new AMQPMessage(
                json_encode($data),
                ['content_type' => 'application/json', 'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]
            );

            $channel->basic_publish($msg, '', $this->queueName);

            $channel->close();
        } catch (\Throwable $e) {
            throw new RuntimeException(sprintf('Failed to publish message to RabbitMQ: %s', $e->getMessage()), 0, $e);
        }
    }

    public function __destruct()
    {
        if ($this->connection->isConnected()) {
            $this->connection->close();
        }
    }
}
