<?php

namespace App\Action\User;

use App\Domain\User\Service\UserCreator;
use App\Domain\User\Exception\UserAlreadyExistsException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use DomainException; // Para capturar exceções gerais de domínio
use InvalidArgumentException; // Para capturar exceções de validação de argumento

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
            // Erro de validação de entrada
            $response->getBody()->write(json_encode([
                'error' => $e->getMessage(),
            ]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');

        } catch (UserAlreadyExistsException $e) {
            // Usuário já existe
            $response->getBody()->write(json_encode([
                'error' => $e->getMessage(),
            ]));
            return $response->withStatus(409)->withHeader('Content-Type', 'application/json');

        } catch (DomainException $e) {
            // Outros erros de domínio inesperados
            $response->getBody()->write(json_encode([
                'error' => 'An unexpected error occurred: ' . $e->getMessage(),
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');

        } catch (\Throwable $e) {
            // Captura qualquer outra exceção não tratada
            $response->getBody()->write(json_encode([
                'error' => 'A server error occurred.',
            ]));
            // Logar $e->getMessage() para depuração
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }
}