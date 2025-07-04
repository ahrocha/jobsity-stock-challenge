<?php

declare(strict_types=1);

namespace App\Domain\Stock\Service;

use App\Domain\Email\Service\EmailService;
use App\Domain\MessageBroker\Interfaces\PublisherInterface;
use App\Domain\Stock\Repository\StockQuoteLogRepository;
use App\Application\Command\SendStockQuoteEmailCommand;
use App\Model\User;
use GuzzleHttp\Client as HttpClient;
use InvalidArgumentException;
use RuntimeException;

final class StockQuoteService
{
    private HttpClient $httpClient;
    private StockQuoteLogRepository $logRepository;
    private EmailService $emailService;
    private PublisherInterface $publisher;
    private string $stooqApiUrl;

    public function __construct(
        HttpClient $httpClient,
        StockQuoteLogRepository $logRepository,
        EmailService $emailService,
        PublisherInterface $publisher,
        string $stooqApiUrl
    ) {
        $this->httpClient = $httpClient;
        $this->logRepository = $logRepository;
        $this->emailService = $emailService;
        $this->publisher = $publisher;
        $this->stooqApiUrl = $stooqApiUrl;
    }

    /**
     * @param string $stockSymbol
     * @param User $user
     * @return array
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function getAndProcessQuote(string $stockSymbol, User $user): array
    {
        if (empty($stockSymbol)) {
            throw new InvalidArgumentException('Stock symbol cannot be empty.');
        }

        $csvData = $this->fetchQuoteFromStooq($stockSymbol);

        $quoteData = $this->parseCsvQuote($csvData, $stockSymbol);

        $this->logRepository->saveLog($user, $quoteData);

        try {
            if (empty($quoteData['symbol']) || empty($quoteData['close'])) {
                throw new InvalidArgumentException('Stock symbol and close price are required for quote email.');
            }
            // if env RMQ_ENABLED = 1, send to RabbitMQ
            $rmqEnabled = filter_var($_ENV['RMQ_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
            if ($rmqEnabled) {

                $messageData = [
                    'command_class' => SendStockQuoteEmailCommand::class,
                    'command_method' => 'handle',
                    'payload' => [
                        'user_id' => $user->id,
                        'user_email' => $user->email,
                        'quote_data' => $quoteData,
                    ],
                ];
                $this->publisher->publish($messageData, 'command_queue');

            } else {
                // Fallback to direct email sending if RabbitMQ is not enabled
                $this->emailService->sendStockQuoteEmail($user, $quoteData);
            }
        } catch (\Throwable $e) {
            error_log('Failed to send stock quote email: '.$e->getMessage());
        }

        return $quoteData;
    }

    /**
     * @param string
     * @return string
     * @throws RuntimeException
     */
    private function fetchQuoteFromStooq(string $stockSymbol): string
    {
        $url = str_replace('{stock_code}', urlencode(strtolower($stockSymbol)), $this->stooqApiUrl);

        try {
            $response = $this->httpClient->get($url);
            if ($response->getStatusCode() !== 200) {
                throw new RuntimeException(sprintf('Stooq API returned status code %d for %s.', $response->getStatusCode(), $stockSymbol));
            }
            return (string)$response->getBody();
        } catch (\Throwable $e) {
            throw new RuntimeException(sprintf('Failed to fetch quote for %s from Stooq API: %s', $stockSymbol, $e->getMessage()), 0, $e);
        }
    }

    /**
     * @param string
     * @param string
     * @return array
     * @throws RuntimeException
     */
    private function parseCsvQuote(string $csvData, string $originalSymbol): array
    {
        $lines = explode("\n", trim($csvData));
        if (count($lines) < 2) {
            throw new RuntimeException('Invalid CSV data received from Stooq API.');
        }

        $headers = str_getcsv($lines[0]);
        $values = str_getcsv($lines[1]);

        if (count($headers) !== count($values)) {
            throw new RuntimeException('CSV header/value mismatch.');
        }

        $parsed = array_combine($headers, $values);

        $symbol = strtoupper($parsed['Symbol'] ?? '');

        $parseNumber = fn ($value) => is_numeric($value) ? (float)$value : null;

        $quote = [
            'name' => $parsed['Name'] ?? 'N/A',
            'symbol' => $symbol,
            'open' => $parseNumber($parsed['Open'] ?? null),
            'high' => $parseNumber($parsed['High'] ?? null),
            'low' => $parseNumber($parsed['Low'] ?? null),
            'close' => $parseNumber($parsed['Close'] ?? null),
        ];

        if (strtolower($quote['symbol']) !== strtolower($originalSymbol)) {
            if (strtoupper($originalSymbol) !== $quote['symbol'] && ($parsed['Open'] ?? 'N/A') === 'N/A') {
                throw new RuntimeException(sprintf('Stock symbol "%s" not found or no data available.', $originalSymbol));
            }
        }

        return $quote;
    }
}
