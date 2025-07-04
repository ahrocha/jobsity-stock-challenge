<?php

declare(strict_types=1);

namespace App\Domain\MessageBroker\Interface;

interface ConsumerInterface
{
    /**
     * @param string|null $queueName
     * @throws \RuntimeException
     */
    public function startConsuming(?string $queueName = null): void;
}
