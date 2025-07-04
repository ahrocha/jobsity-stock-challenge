<?php

declare(strict_types=1);

namespace App\Domain\Email\DTO;

use InvalidArgumentException;

final class EmailMessage
{
    private string $fromEmail;
    private string $fromName;
    private array $to;
    private string $subject;
    private string $body;
    private string $bodyContentType;

    public function __construct(
        string $fromEmail,
        string $fromName,
        array $to,
        string $subject,
        string $body,
        string $bodyContentType = 'text/plain'
    ) {
        if (empty($fromEmail) || empty($fromName) || empty($to) || empty($subject) || empty($body)) {
            throw new InvalidArgumentException('Email message components cannot be empty.');
        }
        foreach ($to as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException(sprintf('Invalid recipient email address: %s', $email));
            }
        }
        $this->fromEmail = $fromEmail;
        $this->fromName = $fromName;
        $this->to = $to;
        $this->subject = $subject;
        $this->body = $body;
        $this->bodyContentType = $bodyContentType;
    }

    public function getFromEmail(): string
    {
        return $this->fromEmail;
    }

    public function getFromName(): string
    {
        return $this->fromName;
    }

    public function getTo(): array
    {
        return $this->to;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getBodyContentType(): string
    {
        return $this->bodyContentType;
    }
}
