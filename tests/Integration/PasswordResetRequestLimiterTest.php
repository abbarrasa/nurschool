<?php

namespace Nurschool\Tests\Integration;

use Nurschool\Infrastructure\Identity\RateLimit\SymfonyPasswordResetRequestLimiter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\RateLimiter\Policy\Window;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class PasswordResetRequestLimiterTest extends TestCase
{
    public function testQuotaReopensAfterTheFixedWindowExpires(): void
    {
        $storage = new InMemoryStorage();
        $factory = new RateLimiterFactory([
            'id' => 'reset',
            'policy' => 'fixed_window',
            'limit' => 2,
            'interval' => '1 hour',
        ], $storage);
        $limiter = new SymfonyPasswordResetRequestLimiter($factory);
        $email = 'unknown@example.com';

        self::assertSame(0, $limiter->consume($email));
        self::assertSame(0, $limiter->consume($email));
        self::assertGreaterThan(0, $limiter->consume($email));
        self::assertSame(0, $limiter->consume('another@example.com'));

        // Seed an exhausted window whose deadline has already passed.
        $expiredAt = microtime(true) - 3601;
        $window = new Window('reset-'.hash('sha256', $email), 3600, 2, $expiredAt);
        $window->add(2, $expiredAt);
        $storage->save($window);

        self::assertSame(0, $limiter->consume($email));
    }
}
