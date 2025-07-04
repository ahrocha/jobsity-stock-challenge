<?php

declare(strict_types=1);

namespace App\Domain\Stock\Mapper;

use App\Domain\Stock\DTO\StockQuote;
use RuntimeException;

final class StooqCsvToStockQuoteMapper
{
    /**
     * Converte dados CSV da API Stooq em um objeto StockQuote.
     *
     * @param string $csvData
     * @param string $originalSymbol
     * @return StockQuote
     * @throws RuntimeException
     */
    public function map(string $csvData, string $originalSymbol): StockQuote
    {
        $lines = explode("\n", trim($csvData));
        if (count($lines) < 2) {
            throw new RuntimeException('Invalid CSV data received from Stooq API: Missing data lines.');
        }

        $headers = str_getcsv($lines[0]);
        $values = str_getcsv($lines[1]);

        if (count($headers) !== count($values)) {
            throw new RuntimeException('CSV header/value mismatch in Stooq API response.');
        }

        $parsed = array_combine($headers, $values);

        $symbol = strtoupper($parsed['Symbol'] ?? '');

        $parseNumber = fn ($value) => is_numeric($value) ? (float)$value : null;

        $quote = new StockQuote(
            $parsed['Name'] ?? $symbol,
            $symbol,
            $parseNumber($parsed['Open'] ?? null),
            $parseNumber($parsed['High'] ?? null),
            $parseNumber($parsed['Low'] ?? null),
            $parseNumber($parsed['Close'] ?? null)
        );

        if (strtolower($quote->symbol) !== strtolower($originalSymbol) && ($parsed['Open'] ?? 'N/A') === 'N/A') {
            throw new RuntimeException(sprintf('Stock symbol "%s" not found or no data available from Stooq API.', $originalSymbol));
        }

        return $quote;
    }
}
