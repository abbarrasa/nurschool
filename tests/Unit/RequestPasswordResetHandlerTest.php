<?php

namespace Nurschool\Tests\Unit;

use Nurschool\Application\Identity\Contract\IdentityPersistence;
use Nurschool\Domain\Identity\Entity\User;
use Nurschool\Application\Notification\Contract\PasswordResetEmailSender;
use Nurschool\Application\Identity\PasswordReset\{PasswordResetPolicy, RequestPasswordResetHandler, RequestPasswordResetCommand};
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Nurschool\Infrastructure\Identity\RateLimit\SymfonyPasswordResetRequestLimiter;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Nurschool\Domain\Identity\Repository\UserRepository;
use Nurschool\Application\Identity\Validation\SuperAdminCredentialsValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class RequestPasswordResetHandlerTest extends TestCase
{
    /** @dataProvider lifetimes */
    public function testRequestStoresOnlyHashAndUsesConfiguredLifetime(int $ttl): void
    {
        $clock = new MockClock('2026-09-30 12:00:00 UTC');
        $user = (new User())->setEmail('ana@example.com');
        $users = $this->createMock(UserRepository::class);
        $users->expects(self::once())->method('findByEmail')->with('ana@example.com')->willReturn($user);
        $em = $this->createMock(IdentityPersistence::class);
        $em->expects(self::once())->method('transaction')->willReturnCallback(static function (callable $operation): void { $operation(); });
        $em->expects(self::once())->method('flush');
        $sender = $this->createMock(PasswordResetEmailSender::class);
        $sender->expects(self::once())->method('send')->with('ana@example.com', self::callback(static function (string $token) use ($user, $clock, $ttl): bool {
            self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $token);
            $hash = new \ReflectionProperty(User::class, 'passwordResetHash');
            self::assertSame(hash('sha256', $token), $hash->getValue($user));
            $expiry = new \ReflectionProperty(User::class, 'passwordResetExpiresAt');
            self::assertEquals($clock->now()->modify('+'.$ttl.' seconds'), $expiry->getValue($user));
            return true;
        }), 'en', $ttl);
        $service = new RequestPasswordResetHandler($clock, new PasswordResetPolicy($ttl), new SymfonyPasswordResetRequestLimiter(new RateLimiterFactory(['id' => 'reset', 'policy' => 'fixed_window', 'limit' => 3, 'interval' => '1 hour'], new InMemoryStorage())), $em, $users, new SuperAdminCredentialsValidator(), $sender, new \Psr\Log\NullLogger());
        $service->handle(new RequestPasswordResetCommand(' ANA@example.com ', 'en'));
    }
    public static function lifetimes(): iterable
    {
        yield 'default one hour' => [3600];
        yield 'fifteen minutes' => [900];
        yield 'two hours' => [7200];
    }

    public function testDeliveryFailureIsLoggedAfterRollbackWithoutSensitiveContext(): void
    {
        $user = (new User())->setEmail('ana@example.com');
        $users = $this->createMock(UserRepository::class);
        $users->method('findByEmail')->willReturn($user);
        $rolledBack = false;
        $em = $this->createMock(IdentityPersistence::class);
        $em->expects(self::once())->method('transaction')->willReturnCallback(static function (callable $operation) use (&$rolledBack): void {
            try {
                $operation();
            } catch (\Throwable $exception) {
                $rolledBack = true;
                throw $exception;
            }
        });
        $sender = $this->createMock(PasswordResetEmailSender::class);
        $sender->expects(self::once())->method('send')->willThrowException(new \RuntimeException('secret-token ana@example.com sensitive-payload'));
        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            'Password reset delivery failed; the transaction was rolled back.',
            self::callback(static function (array $context) use (&$rolledBack): bool {
                self::assertTrue($rolledBack);
                self::assertSame(['failure_type' => \RuntimeException::class], $context);
                return true;
            }),
        );
        $service = new RequestPasswordResetHandler(new MockClock(), new PasswordResetPolicy(3600), new SymfonyPasswordResetRequestLimiter(new RateLimiterFactory(['id' => 'reset', 'policy' => 'fixed_window', 'limit' => 3, 'interval' => '1 hour'], new InMemoryStorage())), $em, $users, new SuperAdminCredentialsValidator(), $sender, $logger);
        $service->handle(new RequestPasswordResetCommand('ana@example.com', 'en'));
    }

    public function testCustomLimitAppliesToUnknownEmailsAndResetsAfterWindow(): void
    {
        $clock = new MockClock('2026-09-30 12:00:00 UTC');
        $users = $this->createMock(UserRepository::class);
        $users->expects(self::exactly(3))->method('findByEmail')->willReturn(null);
        $em = $this->createMock(IdentityPersistence::class);
        $em->expects(self::never())->method('transaction');
        $sender = $this->createMock(PasswordResetEmailSender::class);
        $sender->expects(self::never())->method('send');
        $storage = new InMemoryStorage();
        $limiter = new RateLimiterFactory(['id' => 'reset', 'policy' => 'fixed_window', 'limit' => 2, 'interval' => '1 hour'], $storage);
        $service = new RequestPasswordResetHandler($clock, new PasswordResetPolicy(900), new SymfonyPasswordResetRequestLimiter($limiter), $em, $users, new SuperAdminCredentialsValidator(), $sender, new \Psr\Log\NullLogger());
        $service->handle(new RequestPasswordResetCommand('unknown@example.com', 'en'));
        $service->handle(new RequestPasswordResetCommand(' UNKNOWN@example.com ', 'en'));
        try {
            $service->handle(new RequestPasswordResetCommand('unknown@example.com', 'en'));
            self::fail('The third request must exceed the custom limit of two.');
        } catch (\Nurschool\Application\Identity\Exception\PasswordResetRequestLimitExceeded $exception) {
            self::assertGreaterThan(0, $exception->retryAfter);
        }
        // Simulate a completed window without sleeping or replacing the limiter.
        $window = new \Symfony\Component\RateLimiter\Policy\Window('reset-'.hash('sha256', 'unknown@example.com'), 3600, 2, microtime(true) - 3601);
        $window->add(2, microtime(true) - 3601);
        $storage->save($window);
        $service->handle(new RequestPasswordResetCommand('unknown@example.com', 'en'));
    }
}
