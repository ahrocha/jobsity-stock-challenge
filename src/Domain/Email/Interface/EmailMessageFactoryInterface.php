<?php

declare(strict_types=1);

namespace App\Domain\Email\Interface;

use App\Domain\Email\DTO\EmailMessage;

interface EmailMessageFactoryInterface
{
    /**
     * @param array $data
     * @return EmailMessage
     * @throws \InvalidArgumentException
     */
    public function create(array $data): EmailMessage;
}
