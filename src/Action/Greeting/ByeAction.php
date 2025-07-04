<?php

declare(strict_types=1);

namespace App\Action\Greeting;

use App\Domain\Greeting\Service\GreetingService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ByeAction
{
    private GreetingService $greetingService;

    public function __construct(GreetingService $greetingService)
    {
        $this->greetingService = $greetingService;
    }

    /**
     * @param Request $request
     * @param Response $response
     * @param array $args Route arguments.
     * @return Response
     */
    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'] ?? 'World';

        $body = $this->greetingService->getByeMessage($name);

        $response->getBody()->write($body);

        return $response;
    }
}
