<?php

namespace App\Domain\User\Service;

use App\Domain\User\Exception\UserAlreadyExistsException;
use App\Domain\User\Repository\UserRepository;

final class UserCreator
{
    private $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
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
            throw new UserAlreadyExistsException($email);
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $user = $this->userRepository->createUser([
            'email' => $email,
            'password' => $hashedPassword,
        ]);

        return [
            'id' => $user->id,
            'email' => $user->email,
        ];
    }
}
