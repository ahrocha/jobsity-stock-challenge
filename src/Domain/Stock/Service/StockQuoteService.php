<?php

declare(strict_types=1);

namespace App\Domain\Stock\Service;

use App\Application\Command\SendStockQuoteEmailCommand;
use App\Domain\Email\Interface\EmailMessageFactoryInterface;
use App\Domain\Email\Service\EmailSender;
use App\Domain\MessageBroker\Interface\PublisherInterface;
use App\Domain\Stock\Client\StooqApiClient;
use App\Domain\Stock\DTO\StockQuote;
use App\Domain\Stock\Repository\StockQuoteLogRepository;
use App\Model\User;
use InvalidArgumentException;
use RuntimeException;

final class StockQuoteService
{
    private StooqApiClient $stooqApiClient;
    private StockQuoteLogRepository $logRepository;
    private EmailSender $emailSender;
    private PublisherInterface $publisher;
    private EmailMessageFactoryInterface $emailMessageFactory;

    public function __construct(
        StooqApiClient $stooqApiClient,
        StockQuoteLogRepository $logRepository,
        EmailSender $emailSender,
        PublisherInterface $publisher,
        EmailMessageFactoryInterface $emailMessageFactory,
    ) {
        $this->stooqApiClient = $stooqApiClient;
        $this->logRepository = $logRepository;
        $this->emailSender = $emailSender;
        $this->publisher = $publisher;
        $this->emailMessageFactory = $emailMessageFactory;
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

        /** @param StockQuote $quote */
        $quote = $this->stooqApiClient->fetchQuote($stockSymbol);

        $this->logRepository->saveLog($user, $quote->toArray());

        $messageForBroker = [
            'command_class' => SendStockQuoteEmailCommand::class,
            'command_method' => 'handle',
            'payload' => [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'quote_data' => $quote->toArray(),
            ],
        ];

        try {
            if (empty($quote->toArray()["name"]) || empty($quote->toArray()['close'])) {
                throw new InvalidArgumentException('Stock symbol and close price are required for quote email.');
            }

            // if env RMQ_ENABLED = 1, send to RabbitMQ
            $rmqEnabled = filter_var($_ENV['RMQ_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
            if ($rmqEnabled) {
                $this->publisher->publish($messageForBroker, 'command_queue');
            } else {
                $emailMessage = $this->emailMessageFactory->create([
                    'user' => $user,
                    'quote_data' => $quote->toArray()
                ]);
                $this->emailSender->sendEmail($emailMessage);
            }
        } catch (\Throwable $e) {
            error_log('Failed to send stock quote email: '.$e->getMessage());
        }

        return $quote->toArray();
    }
}
