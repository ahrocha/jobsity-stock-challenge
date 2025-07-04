<?php

namespace App\Action\User;

use App\Domain\User\Service\UserCreator;
use App\Domain\User\Exception\UserAlreadyExistsException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use DomainException;
use InvalidArgumentException;

final class UserCreateAction
{
    private $userCreator;

    public function __construct(UserCreator $userCreator)
    {
        $this->userCreator = $userCreator;
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $userCreatedData = $this->userCreator->createNewUser($data);

            $response->getBody()->write(json_encode($userCreatedData));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');

        } catch (InvalidArgumentException $e) {
            $response->getBody()->write(json_encode([
                'error' => $e->getMessage(),
            ]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');

        } catch (UserAlreadyExistsException $e) {
            $response->getBody()->write(json_encode([
                'error' => $e->getMessage(),
            ]));
            return $response->withStatus(409)->withHeader('Content-Type', 'application/json');

        } catch (DomainException $e) {
            $response->getBody()->write(json_encode([
                'error' => 'An unexpected error occurred: ' . $e->getMessage(),
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');

        } catch (\Throwable $e) {
            $response->getBody()->write(json_encode([
                'error' => 'A server error occurred.',
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }
}