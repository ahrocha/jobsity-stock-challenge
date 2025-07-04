<?php

declare(strict_types=1);

namespace App\Action\History;

use App\Domain\History\Service\QueryHistoryService;
use App\Model\User;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpInternalServerErrorException;
use Slim\Exception\HttpBadRequestException;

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

        $queryParams = $request->getQueryParams();

        $limit = (int)($queryParams['limit'] ?? 10);
        $page = (int)($queryParams['page'] ?? 1);

        if ($limit <= 0) {
            throw new HttpBadRequestException($request, 'Limit parameter must be a positive integer.');
        }
        if ($page <= 0) {
            throw new HttpBadRequestException($request, 'Page parameter must be a positive integer.');
        }

        try {
            $paginatedHistoryData = $this->queryHistoryService->getPaginatedHistoryForUser($user, $page, $limit);

            $response->getBody()->write(json_encode($paginatedHistoryData));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);

        } catch (HttpBadRequestException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new HttpInternalServerErrorException($request, 'An unexpected error occurred while fetching paginated query history.', $e);
        }
    }
}
