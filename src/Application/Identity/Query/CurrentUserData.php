<?php

namespace Nurschool\Application\Identity\Query;

final readonly class CurrentUserData
{
    public function __construct(public string $email)
    {
    }
}
