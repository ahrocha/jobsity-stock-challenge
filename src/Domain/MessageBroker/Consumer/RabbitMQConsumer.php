<?php

declare(strict_types=1);

namespace App\Domain\MessageBroker\Consumer;

use App\Domain\MessageBroker\Interface\ConsumerInterface;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class RabbitMQConsumer implements ConsumerInterface
{
    private AMQPStreamConnection $connection;
    private ContainerInterface $container;
    private string $defaultQueueName;
    private LoggerInterface $logger;

    public function __construct(
        AMQPStreamConnection $connection,
        ContainerInterface $container,
        string $defaultQueueName = 'command_queue',
        LoggerInterface $logger = null
    ) {
        $this->connection = $connection;
        $this->defaultQueueName = $defaultQueueName;
        $this->container = $container;
        $this->logger = $logger;
    }

    public function startConsuming(?string $queueName = null): void
    {
        $targetQueue = $queueName ?? $this->defaultQueueName;

        echo " [*] Waiting for messages on queue '$targetQueue'. To exit press CTRL+C\n";
        $this->logger?->info('Consumer started', ['queue' => $targetQueue]);

        try {
            $channel = $this->connection->channel();
            $channel->queue_declare($targetQueue, false, true, false, false);

            $callback = function (AMQPMessage $msg) use ($channel) {
                echo ' [x] Received ', $msg->body, "\n";
                $data = json_decode($msg->body, true);

                try {
                    $commandClass = $data['command_class'] ?? null;
                    $commandMethod = $data['command_method'] ?? 'handle';
                    $payload = $data['payload'] ?? [];

                    if (!class_exists($commandClass)) {
                        throw new RuntimeException(sprintf('Command class "%s" not found.', $commandClass));
                    }
                    if (!method_exists($commandClass, $commandMethod)) {
                        throw new RuntimeException(sprintf('Command method "%s" not found in class "%s".', $commandMethod, $commandClass));
                    }

                    $commandInstance = $this->container->get($commandClass);

                    call_user_func([$commandInstance, $commandMethod], $payload);

                    echo " [x] Command executed successfully: {$commandClass}::{$commandMethod}\n";
                    $msg->ack();
                } catch (\Throwable $e) {
                    error_log(sprintf('Consumer: Failed to process message %s: %s', $msg->body, $e->getMessage()));
                    $msg->reject(true);
                    $this->logger?->error('Consumer: Failed to process message', [
                        'message' => $msg->body,
                        'error' => $e->getMessage(),
                    ]);
                }
            };

            $channel->basic_consume($targetQueue, '', false, false, false, false, $callback);

            while ($channel->is_consuming()) {
                $channel->wait();
            }

            $channel->close();
        } catch (\Throwable $e) {
            $this->logger?->error('Consumer failed to start', [
                'queue' => $targetQueue,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException(sprintf('Consumer failed to start for queue "%s": %s', $targetQueue, $e->getMessage()), 0, $e);
        }
    }

    public function __destruct()
    {
        if ($this->connection->isConnected()) {
            $this->connection->close();
        }
    }
}
