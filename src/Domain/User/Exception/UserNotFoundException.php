<?php

declare(strict_types=1);

namespace App\Domain\User\Exception;

use DomainException;

final class UserNotFoundException extends DomainException
{
    /**
     * @param int $userId
     * @param string $message
     * @param int $code
     * @param \Throwable|null $previous
     */
    public function __construct(
        int $userId,
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        if ($message === '') {
            $message = sprintf('User with ID "%d" not found.', $userId);
        }

        parent::__construct($message, $code, $previous);
    }
}
