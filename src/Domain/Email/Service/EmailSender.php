<?php

declare(strict_types=1);

namespace App\Domain\Email\Service;

use App\Domain\Email\DTO\EmailMessage;
use Psr\Log\LoggerInterface;
use Swift_Mailer;
use Swift_Message;

final class EmailSender
{
    private Swift_Mailer $mailer;
    private LoggerInterface $logger;

    public function __construct(Swift_Mailer $mailer, LoggerInterface $logger)
    {
        $this->mailer = $mailer;
        $this->logger = $logger;
    }

    /**
     * @param EmailMessage $emailMessage
     * @return int
     * @throws \Throwable
     */
    public function sendEmail(EmailMessage $emailMessage): int
    {
        $message = (new Swift_Message($emailMessage->getSubject()))
            ->setFrom([$emailMessage->getFromEmail() => $emailMessage->getFromName()])
            ->setTo($emailMessage->getTo())
            ->setBody($emailMessage->getBody(), $emailMessage->getBodyContentType());

        $this->logger->info('Sending email', [
            'from' => $emailMessage->getFromEmail(),
            'to' => $emailMessage->getTo(),
            'subject' => $emailMessage->getSubject(),
        ]);
        return $this->mailer->send($message);
    }
}
