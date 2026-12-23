<?php

namespace Nurschool\Application\Identity\Registration;

final readonly class VerifyAccountCommand
{
    public function __construct(#[\SensitiveParameter] public string $token)
    {
    }
}
