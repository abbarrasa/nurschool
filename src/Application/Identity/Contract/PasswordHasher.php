<?php

namespace Nurschool\Application\Identity\Contract;

use Nurschool\Domain\Identity\Entity\User;

interface PasswordHasher
{
    public function hash(User $user, #[\SensitiveParameter] string $password): string;
}
