<?php

namespace App\Domain\User\Service;

use App\Domain\User\Exception\UserAlreadyExistsException;
use App\Domain\User\Repository\UserRepository;
use Psr\Log\LoggerInterface;

final class UserCreator
{
    private UserRepository $userRepository;
    private LoggerInterface $logger;

    public function __construct(
        UserRepository $userRepository,
        LoggerInterface $logger
    ) {
        $this->userRepository = $userRepository;
        $this->logger = $logger;
    }

    /**
     * Creates a new user in the system.
     *
     * @param array $data User data containing 'email' and 'password'.
     * @return array The created user's data: 'id' and 'email'.
     * @throws UserAlreadyExistsException
     * @throws \InvalidArgumentException
     */
    public function createNewUser(array $data): array
    {
        if (empty($data['email']) || empty($data['password'])) {
            throw new \InvalidArgumentException('Email and password are required');
        }

        $email = $data['email'];
        $password = $data['password'];

        if ($this->userRepository->existsByEmail($email)) {
            $this->logger->warning('User creation failed: email already exists', ['email' => $email]);
            throw new UserAlreadyExistsException($email);
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $user = $this->userRepository->createUser([
            'email' => $email,
            'password' => $hashedPassword,
        ]);

        $this->logger->info('User created successfully', ['user_id' => $user->id, 'email' => $email]);
        return [
            'id' => $user->id,
            'email' => $user->email,
        ];
    }
}
