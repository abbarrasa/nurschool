<?php

namespace Nurschool\Application\Identity\PasswordReset;

final readonly class RequestPasswordResetCommand
{
    public function __construct(
        public mixed $email,
        public string $locale,
    ) {
    }
}
