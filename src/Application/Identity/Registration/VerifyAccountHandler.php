<?php

namespace Nurschool\Application\Identity\Registration;

use Nurschool\Application\Identity\Exception\InvalidIdentityInput;
use Nurschool\Domain\Identity\Repository\UserRepository;

final readonly class VerifyAccountHandler
{
    public function __construct(private UserRepository $users)
    {
    }

    public function handle(VerifyAccountCommand $command): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $command->token)) {
            throw new InvalidIdentityInput('Invalid verification token.');
        }
        // Conditional consumption preserves single-use behavior under concurrent requests.
        if ($this->users->consumeVerificationToken($command->token) !== 1) {
            throw new InvalidIdentityInput('Verification token is expired or already consumed.');
        }
    }
}
