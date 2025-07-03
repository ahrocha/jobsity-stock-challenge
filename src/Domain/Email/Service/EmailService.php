<?php

declare(strict_types=1);

namespace App\Domain\Email\Service;

use Swift_Mailer;
use Swift_Message;
use App\Model\User;
use InvalidArgumentException;

final class EmailService
{
    private Swift_Mailer $mailer;
    private string $senderEmail;
    private string $senderName;

    public function __construct(Swift_Mailer $mailer, string $senderEmail, string $senderName)
    {
        $this->mailer = $mailer;
        $this->senderEmail = $senderEmail;
        $this->senderName = $senderName;
    }

    /**
     * @param User $user
     * @param array $quoteData
     * @return int
     */
    public function sendStockQuoteEmail(User $user, array $quoteData): int
    {
        if (empty($user->email)) {
            throw new InvalidArgumentException('User email is required to send stock quote email.');
        }
        if (empty($quoteData['symbol']) || empty($quoteData['close'])) {
            throw new InvalidArgumentException('Stock symbol and close price are required for quote email.');
        }

        $subject = sprintf('Stock Quote for %s', $quoteData['symbol']);
        $body = sprintf(
            "Subject: %s\n\n" .
            "Hello %s,\n\nHere is your requested stock quote:\n\n" .
            "Company: %s\n" .
            "Symbol: %s\n" .
            "Open: %s\n" .
            "High: %s\n" .
            "Low: %s\n" .
            "Close: %s\n\n" .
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
        $message = (new Swift_Message('Hello from PHP Challenge'))
            ->setFrom([$_ENV['MAILER_FROM_ADDRESS'] ?? 'phpchallenge@jobsity.io' => $_ENV['MAILER_FROM_NAME'] ?? 'PHP Challenge'])
            ->setTo([$user->email])
            ->setBody($body, 'text/plain');

        return $this->mailer->send($message);
    }
}