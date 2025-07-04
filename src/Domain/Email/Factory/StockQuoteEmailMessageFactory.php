<?php

declare(strict_types=1);

namespace App\Domain\Email\Factory;

use App\Domain\Email\DTO\EmailMessage;
use App\Domain\Email\Interface\EmailMessageFactoryInterface;
use App\Model\User;
use InvalidArgumentException;

final class StockQuoteEmailMessageFactory implements EmailMessageFactoryInterface
{
    private string $defaultFromAddress;
    private string $defaultFromName;

    public function __construct(string $defaultFromAddress, string $defaultFromName)
    {
        $this->defaultFromAddress = $defaultFromAddress;
        $this->defaultFromName = $defaultFromName;
    }

    /**
     * @param array $data
     * @return EmailMessage
     * @throws InvalidArgumentException
     */
    public function create(array $data): EmailMessage
    {
        /** @var User $user */
        $user = $data['user'] ?? null;
        $quoteData = $data['quote_data'] ?? null;

        if (!$user instanceof User || empty($user->email)) {
            throw new InvalidArgumentException('User object with email is required to create stock quote email message.');
        }
        if (empty($quoteData['symbol']) || empty($quoteData['close'])) {
            throw new InvalidArgumentException('Stock symbol and close price are required to create quote email message.');
        }

        $subject = sprintf('Stock Quote for %s', $quoteData['symbol']);
        $body = sprintf(
            "Subject: %s\n\n".
            "Hello %s,\n\nHere is your requested stock quote:\n\n".
            "Company: %s\n".
            "Symbol: %s\n".
            "Open: %s\n".
            "High: %s\n".
            "Low: %s\n".
            "Close: %s\n\n".
            "Best regards,\nYour Stock Tracker App",
            $subject,
            $user->email,
            $quoteData['name'] ?? $quoteData['symbol'],
            $quoteData['symbol'],
            $quoteData['open'] ?? 'N/A',
            $quoteData['high'] ?? 'N/A',
            $quoteData['low'] ?? 'N/A',
            $quoteData['close']
        );

        return new EmailMessage(
            $this->defaultFromAddress,
            $this->defaultFromName,
            [$user->email],
            $subject,
            $body,
            'text/plain'
        );
    }
}
