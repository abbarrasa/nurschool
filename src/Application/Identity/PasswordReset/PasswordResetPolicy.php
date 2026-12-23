<?php

namespace Nurschool\Application\Identity\PasswordReset;


final readonly class PasswordResetPolicy
{
    public function __construct(
        public int $ttl,
    ) {
        if ($ttl < 1) {
            throw new \InvalidArgumentException('Password reset lifetime must be a positive number of seconds.');
        }
    }
}
