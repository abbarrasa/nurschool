<?php

namespace Nurschool\Application\Identity\Exception;

final class PasswordResetRequestLimitExceeded extends \RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct('Password reset request limit exceeded.');
    }
}
