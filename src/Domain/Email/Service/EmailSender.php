<?php

declare(strict_types=1);

namespace App\Domain\Email\Service;

use App\Domain\Email\DTO\EmailMessage;
use Swift_Mailer;
use Swift_Message;

final class EmailSender
{
    private Swift_Mailer $mailer;

    public function __construct(Swift_Mailer $mailer)
    {
        $this->mailer = $mailer;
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

        return $this->mailer->send($message);
    }
}
