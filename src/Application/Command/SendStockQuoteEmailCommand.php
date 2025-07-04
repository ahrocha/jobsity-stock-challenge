<?php

declare(strict_types=1);

namespace App\Application\Command;

use App\Domain\Email\Service\EmailService;
use App\Domain\User\Repository\UserRepository;
use App\Model\User;
use InvalidArgumentException;
use RuntimeException;

final class SendStockQuoteEmailCommand
{
    private EmailService $emailService;
    private UserRepository $userRepository;

    public function __construct(
        EmailService $emailService,
        UserRepository $userRepository
    ) {
        $this->emailService = $emailService;
        $this->userRepository = $userRepository;
    }

    /**
     * @param array $payload
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function handle(array $payload): void
    {
        // Validar payload
        if (empty($payload['user_id']) || empty($payload['quote_data'])) {
            throw new InvalidArgumentException('Payload for SendStockQuoteEmailCommand is incomplete.');
        }

        /** @var User|null $user */
        $user = $this->userRepository->findUserById($payload['user_id']);

        if (!$user) {
            throw new RuntimeException(sprintf('User with ID %d not found for email command.', $payload['user_id']));
        }

        $this->emailService->sendStockQuoteEmail($user, $payload['quote_data']);
    }
}
