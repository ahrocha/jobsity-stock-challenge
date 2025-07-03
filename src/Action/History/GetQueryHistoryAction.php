<?php

declare(strict_types=1);

namespace App\Action\History;

use App\Domain\History\Service\QueryHistoryService;
use App\Model\User;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpInternalServerErrorException;

final class GetQueryHistoryAction
{
    private QueryHistoryService $queryHistoryService;

    public function __construct(QueryHistoryService $queryHistoryService)
    {
        $this->queryHistoryService = $queryHistoryService;
    }

    /**
     * @param Request $request
     * @param Response $response
     * @return Response
     * @throws HttpInternalServerErrorException
     */
    public function __invoke(Request $request, Response $response): Response
    {
        /** @var User $user */
        $user = $request->getAttribute('user');

        if (!$user) {
            throw new HttpInternalServerErrorException($request, 'Authenticated user not found in request.');
        }

        try {
            $historyData = $this->queryHistoryService->getHistoryForUser($user);

            $response->getBody()->write(json_encode($historyData));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);

        } catch (\Throwable $e) {
            throw new HttpInternalServerErrorException($request, 'An unexpected error occurred while fetching query history.', $e);
        }
    }
}
