<?php

declare(strict_types=1);

namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Slim\Exception\HttpUnauthorizedException;
use App\Domain\User\Repository\UserRepository;
use App\Domain\User\Exception\UserNotFoundException;

class JwtMiddleware
{
    private string $jwtSecret;
    private UserRepository $userRepository;

    public function __construct(string $jwtSecret, UserRepository $userRepository)
    {
        $this->jwtSecret = $jwtSecret;
        $this->userRepository = $userRepository;
    }

    public function __invoke(Request $request, RequestHandlerInterface $handler): Response
    {
        $authHeader = $request->getHeaderLine('Authorization');
        $token = str_replace('Bearer ', '', $authHeader);

        if (!$token) {
            throw new HttpUnauthorizedException($request, "Missing token");
        }

        try {
            // 1. Decode JWT token
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));

            // 2. Extract user ID from decoded payload
            // 'sub' is the standard field for subject, which is the user ID.
            $userId = (int) ($decoded->sub ?? 0);

            if ($userId === 0) {
                throw new HttpUnauthorizedException($request, "Invalid token payload: missing user ID.");
            }

            $user = $this->userRepository->findUserById($userId);

            if (!$user) {
                throw new HttpUnauthorizedException($request, "User not found for token.");
            }

            $request = $request->withAttribute('user', $user);

        } catch (UserNotFoundException $e) {
            throw new HttpUnauthorizedException($request, "Invalid token: user not found.", $e);
        } catch (\Exception $e) {
            // If the JWT cannot be decoded or is invalid, we throw an unauthorized exception.
            throw new HttpUnauthorizedException($request, "Invalid token.", $e);
        }

        return $handler->handle($request);
    }
}
