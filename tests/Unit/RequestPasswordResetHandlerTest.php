<?php

namespace Nurschool\Tests\Unit;

use Nurschool\Application\Identity\Contract\IdentityPersistence;
use Nurschool\Domain\Identity\Entity\User;
use Nurschool\Application\Notification\Contract\PasswordResetEmailSender;
use Nurschool\Application\Identity\PasswordReset\{PasswordResetPolicy, RequestPasswordResetHandler, RequestPasswordResetCommand};
use Nurschool\Domain\Identity\Repository\UserRepository;
use Nurschool\Application\Identity\Validation\SuperAdminCredentialsValidator;
use Nurschool\Application\Identity\Contract\PasswordResetRequestLimiter;
use Nurschool\Application\Identity\Exception\PasswordResetRequestLimitExceeded;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\NullLogger;

final class RequestPasswordResetHandlerTest extends TestCase
{
    /** @dataProvider lifetimes */
    public function testRequestStoresOnlyHashAndUsesConfiguredLifetime(int $ttl): void
    {
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-09-30 12:00:00 UTC'));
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
        $limiter = $this->createMock(PasswordResetRequestLimiter::class);
        $limiter->expects(self::once())->method('consume')->with('ana@example.com')->willReturn(0);
        $service = new RequestPasswordResetHandler($clock, new PasswordResetPolicy($ttl), $limiter, $em, $users, new SuperAdminCredentialsValidator(), $sender, new NullLogger());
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
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-09-30 12:00:00 UTC'));
        $limiter = $this->createStub(PasswordResetRequestLimiter::class);
        $limiter->method('consume')->willReturn(0);
        $service = new RequestPasswordResetHandler($clock, new PasswordResetPolicy(3600), $limiter, $em, $users, new SuperAdminCredentialsValidator(), $sender, $logger);
        $service->handle(new RequestPasswordResetCommand('ana@example.com', 'en'));
    }

    public function testRejectedRequestStopsBeforeLookupOrDelivery(): void
    {
        $limiter = $this->createMock(PasswordResetRequestLimiter::class);
        $limiter->expects(self::once())->method('consume')->with('unknown@example.com')->willReturn(120);
        $users = $this->createMock(UserRepository::class);
        $users->expects(self::never())->method('findByEmail');
        $persistence = $this->createMock(IdentityPersistence::class);
        $persistence->expects(self::never())->method('transaction');
        $sender = $this->createMock(PasswordResetEmailSender::class);
        $sender->expects(self::never())->method('send');

        $handler = new RequestPasswordResetHandler(
            $this->createStub(ClockInterface::class),
            new PasswordResetPolicy(900),
            $limiter,
            $persistence,
            $users,
            new SuperAdminCredentialsValidator(),
            $sender,
            new NullLogger(),
        );

        try {
            $handler->handle(new RequestPasswordResetCommand(' UNKNOWN@example.com ', 'en'));
            self::fail('The request must be rejected when the limiter returns a retry delay.');
        } catch (PasswordResetRequestLimitExceeded $exception) {
            self::assertSame(120, $exception->retryAfter);
        }
    }
}
