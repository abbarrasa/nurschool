<?php

namespace Nurschool\Application\Identity\PasswordReset;

final readonly class ResetPasswordCommand
{
    public function __construct(
        #[\SensitiveParameter] public mixed $token,
        #[\SensitiveParameter] public mixed $password,
    ) {
    }
}
