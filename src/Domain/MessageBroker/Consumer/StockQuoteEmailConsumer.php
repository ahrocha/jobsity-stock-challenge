<?php

declare(strict_types=1);

namespace App\Domain\MessageBroker\Consumer;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use App\Domain\Email\Service\EmailService;
use App\Domain\User\Repository\UserRepository;
use App\Model\User;

final class StockQuoteEmailConsumer
{
    private AMQPStreamConnection $connection;
    private EmailService $emailService;
    private UserRepository $userRepository;
    private string $queueName;

    public function __construct(
        AMQPStreamConnection $connection,
        EmailService $emailService,
        UserRepository $userRepository,
        string $queueName
    ) {
        $this->connection = $connection;
        $this->emailService = $emailService;
        $this->userRepository = $userRepository;
        $this->queueName = $queueName;
    }

    public function startConsuming(): void
    {
        echo " Waiting for messages. To exit press CTRL+C\n";

        try {
            $channel = $this->connection->channel();
            $channel->queue_declare($this->queueName, false, true, false, false);

            $callback = function (AMQPMessage $msg) use ($channel) {
                echo ' [x] Received ', $msg->body, "\n";
                $data = json_decode($msg->body, true);

                try {
                    /** @var User|null $user */
                    $user = $this->userRepository->findUserById($data['user_id']);

                    if (!$user) {
                        error_log(sprintf('Consumer: User with ID %d not found for email, message acknowledged and skipped.', $data['user_id']));
                        $msg->ack();
                        return;
                    }

                    $this->emailService->sendStockQuoteEmail($user, $data['quote']);
                    echo "Email sent successfully for user " . $user->email . "!\n";
                    $msg->ack();
                } catch (\Throwable $e) {
                    $msg->reject(true);
                    sleep(5);
                }
            };

            $channel->basic_consume($this->queueName, '', false, false, false, false, $callback);

            while ($channel->is_consuming()) {
                $channel->wait();
            }

        } catch (\Throwable $e) {
            error_log("Consumer startup failed: " . $e->getMessage());
            echo "Consumer failed to start. Check logs for details.\n";
        } finally {
            if (isset($channel) && $channel->is_open()) {
                $channel->close();
            }
        }
    }

    public function __destruct()
    {
        if ($this->connection->isConnected()) {
            $this->connection->close();
        }
    }
}
