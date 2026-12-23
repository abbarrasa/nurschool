<?php

namespace Nurschool\Infrastructure\Identity\RateLimit;

use Nurschool\Application\Identity\Contract\PasswordResetRequestLimiter;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final readonly class SymfonyPasswordResetRequestLimiter implements PasswordResetRequestLimiter
{
    public function __construct(private RateLimiterFactoryInterface $limiter)
    {
    }

    public function consume(string $normalizedEmail): int
    {
        $limit = $this->limiter->create(hash('sha256', $normalizedEmail))->consume();
        if ($limit->isAccepted()) {
            return 0;
        }

        return max(1, $limit->getRetryAfter()->getTimestamp() - time());
    }
}
