<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidOtpException extends RuntimeException
{
    public function __construct(string $message = 'Invalid or expired verification code.')
    {
        parent::__construct($message);
    }
}
