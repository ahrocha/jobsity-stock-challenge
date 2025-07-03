<?php

declare(strict_types=1);

namespace App\Domain\Greeting\Service;

final class GreetingService
{
    /**
     * @param string $name
     * @return string The Hello message.
     */
    public function getHelloMessage(string $name): string
    {
        return sprintf('Hello, %s', $name);
    }

    /**
     * @param string $name
     * @return string The bye message.
     */
    public function getByeMessage(string $name): string
    {
        return sprintf('Bye, %s', $name);
    }
}
