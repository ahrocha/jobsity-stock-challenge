<?php

namespace App\Domain\Auth\Service;

use App\Domain\Auth\Exception\InvalidCredentialsException;
use App\Domain\User\Repository\UserRepository;
use Firebase\JWT\JWT;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;

final class AuthService
{
    private UserRepository $userRepository;
    private string $jwtSecret;
    private LoggerInterface $logger;

    public function __construct(
        UserRepository $userRepository,
        string $jwtSecret,
        LoggerInterface $logger
    ) {
        $this->userRepository = $userRepository;
        $this->jwtSecret = $jwtSecret;
        $this->logger = $logger;
    }

    /**
     * @param string $email
     * @param string $password
     * @return string The generated JWT token.
     * @throws InvalidArgumentException
     * @throws InvalidCredentialsException
     */
    public function authenticate(string $email, string $password): string
    {
        if (empty($email) || empty($password)) {
            $this->logger->error('Authentication failed: email or password is empty.', ['email' => $email]);
            throw new InvalidArgumentException('Email and password are required.');
        }

        $user = $this->userRepository->findUserByEmail($email);

        if (!$user || !password_verify($password, $user->password)) {
            $this->logger->error('Authentication failed: invalid credentials.', ['email' => $email]);
            throw new InvalidCredentialsException();
        }

        $payload = [
            'sub' => $user->id,
            'email' => $user->email,
            'iat' => time(),
            'exp' => time() + (60 * 60),
        ];

        $this->logger->info('User authenticated successfully.', ['user_id' => $user->id, 'email' => $email]);
        return JWT::encode($payload, $this->jwtSecret ?? $_ENV['JWT_SECRET'], 'HS256');
    }
}
