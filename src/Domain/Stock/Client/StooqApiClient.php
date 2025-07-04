<?php

declare(strict_types=1);

namespace App\Domain\Stock\Client;

use App\Domain\Stock\DTO\StockQuote;
use App\Domain\Stock\Mapper\StooqCsvToStockQuoteMapper;
use GuzzleHttp\Client as HttpClient;
use RuntimeException;

final class StooqApiClient
{
    private HttpClient $httpClient;
    private StooqCsvToStockQuoteMapper $mapper;
    private string $stooqApiUrl;

    public function __construct(HttpClient $httpClient, StooqCsvToStockQuoteMapper $mapper, string $stooqApiUrl)
    {
        $this->httpClient = $httpClient;
        $this->mapper = $mapper;
        $this->stooqApiUrl = $stooqApiUrl;
    }

    /**
     * @param string $stockSymbol
     * @return StockQuote
     * @throws RuntimeException
     */
    public function fetchQuote(string $stockSymbol): StockQuote
    {
        $url = str_replace('{stock_code}', urlencode(strtolower($stockSymbol)), $this->stooqApiUrl);

        try {
            $response = $this->httpClient->get($url);
            if ($response->getStatusCode() !== 200) {
                throw new RuntimeException(sprintf('Stooq API returned status code %d for %s.', $response->getStatusCode(), $stockSymbol));
            }
            $csvData = (string)$response->getBody();

            return $this->mapper->map($csvData, $stockSymbol);
        } catch (\Throwable $e) {
            throw new RuntimeException(sprintf('Failed to fetch and parse quote for %s from Stooq API: %s', $stockSymbol, $e->getMessage()), 0, $e);
        }
    }
}
