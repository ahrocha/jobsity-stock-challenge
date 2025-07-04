<?php

declare(strict_types=1);

namespace App\Domain\MessageBroker\Interface;

interface PublisherInterface
{
    /**
     * @param array $data
     * @param string|null $routingKey
     * @throws \RuntimeException
     */
    public function publish(array $data, ?string $routingKey = null): void;
}
