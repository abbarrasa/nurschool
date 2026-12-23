<?php

namespace Nurschool\Infrastructure\Identity\Security;

use Nurschool\Application\Identity\Contract\PasswordHasher;
use Nurschool\Domain\Identity\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class SymfonyPasswordHasher implements PasswordHasher
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function hash(User $user, #[\SensitiveParameter] string $password): string
    {
        return $this->hasher->hashPassword(new SecurityUser($user), $password);
    }
}
