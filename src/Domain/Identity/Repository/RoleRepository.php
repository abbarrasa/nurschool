<?php

namespace Nurschool\Domain\Identity\Repository;

use Nurschool\Domain\Identity\Entity\Role;

interface RoleRepository
{
    public function findByName(string $name): ?Role;
}
