<?php

namespace Nurschool\Application\Identity\Contract;

interface PasswordResetRequestLimiter
{
    /** Consume one attempt and return the retry delay in seconds, or zero when accepted. */
    public function consume(string $normalizedEmail): int;
}
