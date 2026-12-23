<?php

namespace Nurschool\Application\Identity\Registration;

final readonly class RegisterUserCommand
{
    public function __construct(
        public mixed $email,
        #[\SensitiveParameter] public mixed $password,
        public mixed $roles,
        public string $locale,
    ) {
    }
}
