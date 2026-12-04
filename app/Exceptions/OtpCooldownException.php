<?php

namespace App\Exceptions;

use RuntimeException;

class OtpCooldownException extends RuntimeException
{
    public function __construct(public readonly int $retryAfter = 60)
    {
        parent::__construct('Please wait before requesting another code.');
    }
}
