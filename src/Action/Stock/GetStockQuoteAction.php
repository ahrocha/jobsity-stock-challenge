<?php

declare(strict_types=1);

namespace App\Action\Stock;

use App\Domain\Stock\Service\StockQuoteService;
use App\Model\User;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use InvalidArgumentException;
use RuntimeException;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpInternalServerErrorException;

final class GetStockQuoteAction
{
    private StockQuoteService $stockQuoteService;

    public function __construct(StockQuoteService $stockQuoteService)
    {
        $this->stockQuoteService = $stockQuoteService;
    }

    /**
     * @param Request $request
     * @param Response $response.
     * @param array $args
     * @return Response
     * @throws HttpBadRequestException
     * @throws HttpInternalServerErrorException
     */
    public function __invoke(Request $request, Response $response, array $args): Response
    {
        /** @var User $user */
        $user = $request->getAttribute('user');

        if (!$user) {
            throw new HttpInternalServerErrorException($request, 'Authenticated user not found in request.');
        }

        $queryParams = $request->getQueryParams();
        $stockSymbol = $queryParams['q'] ?? null;

        try {
            if (empty($stockSymbol)) {
                throw new HttpBadRequestException($request, 'Stock symbol "q" query parameter is required.');
            }

            $quoteData = $this->stockQuoteService->getAndProcessQuote($stockSymbol, $user);

            $response->getBody()->write(json_encode($quoteData));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);

        } catch (HttpBadRequestException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new HttpBadRequestException($request, $e->getMessage(), $e);
        } catch (RuntimeException $e) {
            throw new HttpInternalServerErrorException($request, $e->getMessage(), $e);
        } catch (\Throwable $e) {
            throw new HttpInternalServerErrorException($request, 'An unexpected error occurred while fetching stock quote.', $e);
        }
    }
}