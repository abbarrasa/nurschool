<?php

namespace Nurschool\Tests\Unit;

use Nurschool\Domain\Identity\Entity\User;
use Nurschool\Infrastructure\Identity\Security\SecurityUser;
use Nurschool\Infrastructure\Identity\Security\VerifiedUserChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;

final class VerifiedUserCheckerTest extends TestCase
{
    public function testPendingAccountIsRejected(): void
    {
        $this->expectException(CustomUserMessageAccountStatusException::class);
        (new VerifiedUserChecker())->checkPostAuth(new SecurityUser(new User()));
    }

    public function testVerifiedAccountIsAccepted(): void
    {
        $user = (new User())->markVerified();
        (new VerifiedUserChecker())->checkPostAuth(new SecurityUser($user));
        self::assertTrue($user->isVerified());
    }
}
