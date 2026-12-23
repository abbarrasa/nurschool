<?php

namespace Nurschool\Infrastructure\Identity\Security;

use Nurschool\Application\Identity\Contract\CurrentIdentity;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class SymfonyCurrentIdentity implements CurrentIdentity
{
    public function __construct(private Security $security)
    {
    }

    public function email(): ?string
    {
        $user = $this->security->getUser();

        return $user instanceof SecurityUser ? $user->getUserIdentifier() : null;
    }
}
