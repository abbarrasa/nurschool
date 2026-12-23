<?php

namespace Nurschool\Application\Identity\Administration;

final readonly class CreateSuperAdminCommand
{
    public function __construct(public string $email, #[\SensitiveParameter] public string $password)
    {
    }
}
