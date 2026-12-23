<?php

namespace Nurschool\Application\Identity\Exception;

final class IdentityConflict extends \RuntimeException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
