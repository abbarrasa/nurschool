<?php

namespace Nurschool\Application\Identity\Query;

use Nurschool\Application\Identity\Contract\CurrentIdentity;

final readonly class GetCurrentUserHandler
{
    public function __construct(private CurrentIdentity $identity)
    {
    }

    public function handle(GetCurrentUserQuery $query): ?CurrentUserData
    {
        $email = $this->identity->email();

        return $email === null ? null : new CurrentUserData($email);
    }
}
