<?php

namespace Nurschool\Domain\Identity\Repository;

use Nurschool\Domain\Identity\Entity\User;

interface UserRepository
{
    public function findByEmail(string $email): ?User;

    public function findUserByPasswordResetToken(#[\SensitiveParameter] string $token, \DateTimeImmutable $now): ?User;

    public function consumePasswordResetToken(#[\SensitiveParameter] string $token, string $passwordHash, \DateTimeImmutable $now): int;

    public function consumeVerificationToken(string $token): int;
}
