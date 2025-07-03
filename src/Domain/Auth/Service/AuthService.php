<?php

namespace App\Domain\Auth\Service;

use App\Domain\User\Repository\UserRepository;
use App\Domain\Auth\Exception\InvalidCredentialsException;
use Firebase\JWT\JWT;
use InvalidArgumentException;

final class AuthService
{
    private $userRepository;
    private $jwtSecret;

    public function __construct(UserRepository $userRepository, string $jwtSecret)
    {
        $this->userRepository = $userRepository;
        $this->jwtSecret = $jwtSecret;
    }

    /**
     * Authenticate a user and generate a JWT token.
     *
     * @param string $email
     * @param string $password
     * @return string The generated JWT token.
     * @throws InvalidArgumentException
     * @throws InvalidCredentialsException
     */
    public function authenticate(string $email, string $password): string
    {
        if (empty($email) || empty($password)) {
            throw new InvalidArgumentException('Email and password are required.');
        }

        $user = $this->userRepository->findUserByEmail($email);

        if (!$user || !password_verify($password, $user->password)) {
            throw new InvalidCredentialsException();
        }

        $payload = [
            'sub' => $user->id,
            'email' => $user->email,
            'iat' => time(),
            'exp' => time() + (60 * 60),
        ];

        return JWT::encode($payload, $this->jwtSecret ?? $_ENV['JWT_SECRET'], 'HS256');
    }
}
