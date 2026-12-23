<?php

namespace Nurschool\Application\Identity\Exception;

class InvalidIdentityInput extends \RuntimeException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
