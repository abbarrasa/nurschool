<?php

namespace Nurschool\Domain\Identity\Repository;

use Nurschool\Domain\Identity\Entity\SocialIdentity;

interface SocialIdentityRepository
{
    public function findByProviderAndSubject(string $provider, string $subject): ?SocialIdentity;

    public function add(SocialIdentity $identity): void;
}
