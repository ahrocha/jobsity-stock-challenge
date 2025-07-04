<?php

declare(strict_types=1);

namespace App\Domain\MessageBroker\Interfaces;

interface ConsumerInterface
{
    /**
     * @param string|null $queueName
     * @throws \RuntimeException
     */
    public function startConsuming(?string $queueName = null): void;
}
