<?php

namespace Nurschool\Application\Identity\Contract;

use Nurschool\Domain\Identity\Entity\User;

interface IdentityPersistence
{
    /** @param callable(): void $operation */
    public function transaction(callable $operation): void;

    public function add(User $user): void;

    public function flush(): void;

    public function refresh(User $user): void;
}
