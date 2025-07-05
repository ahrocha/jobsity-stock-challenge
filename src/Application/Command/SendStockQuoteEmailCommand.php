<?php

declare(strict_types=1);

namespace App\Application\Command;

use App\Domain\Email\Interface\EmailMessageFactoryInterface;
use App\Domain\Email\Service\EmailSender;
use App\Domain\User\Repository\UserRepository;
use App\Model\User;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class SendStockQuoteEmailCommand
{
    private EmailSender $emailSender;
    private UserRepository $userRepository;
    private EmailMessageFactoryInterface $emailMessageFactory;
    private LoggerInterface $logger;

    public function __construct(
        EmailSender $emailSender,
        UserRepository $userRepository,
        EmailMessageFactoryInterface $emailMessageFactory,
        LoggerInterface $logger
    ) {
        $this->emailSender = $emailSender;
        $this->userRepository = $userRepository;
        $this->emailMessageFactory = $emailMessageFactory;
        $this->logger = $logger;
    }

    /**
     * @param array $payload
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function handle(array $payload): void
    {
        if (empty($payload['user_id']) || empty($payload['quote_data'])) {
            throw new InvalidArgumentException('Payload for SendStockQuoteEmailCommand is incomplete.');
        }

        /** @var User|null $user */
        $user = $this->userRepository->findUserById($payload['user_id']);

        if (!$user) {
            throw new RuntimeException(sprintf('User with ID %d not found for email command.', $payload['user_id']));
        }

        $payload['quote_data']['body'] += "\n\nThis email was sent using RabbitMQ consumer.";

        $emailMessage = $this->emailMessageFactory->create([
            'user' => $user,
            'quote_data' => $payload['quote_data']
        ]);

        $this->emailSender->sendEmail($emailMessage);
    }
}
