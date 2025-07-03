<?php

namespace App\Domain\Auth\Exception;

use DomainException;

final class InvalidCredentialsException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Invalid credentials provided.');
    }
}
