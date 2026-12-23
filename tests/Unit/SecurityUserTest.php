<?php

namespace Nurschool\Tests\Unit;

use Nurschool\Domain\Identity\Entity\User;
use Nurschool\Infrastructure\Identity\Security\SecurityUser;
use PHPUnit\Framework\TestCase;

final class SecurityUserTest extends TestCase
{
    public function testSerializationPreservesPasswordFingerprintWithoutSerializingHash(): void
    {
        $passwordHash = 'encoded-password-hash-that-must-not-be-stored';
        $securityUser = new SecurityUser((new User())->setEmail('ana@example.com')->setPassword($passwordHash));

        $serialized = serialize($securityUser);
        self::assertStringNotContainsString($passwordHash, $serialized);

        $restored = unserialize($serialized);
        self::assertInstanceOf(SecurityUser::class, $restored);
        self::assertSame(hash('crc32c', $passwordHash), $restored->getPassword());
        self::assertSame($serialized, serialize($restored));
    }
}
