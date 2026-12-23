<?php

namespace Nurschool\Application\Identity\PasswordReset;

use Psr\Clock\ClockInterface;
use Nurschool\Application\Identity\Contract\IdentityPersistence;
use Nurschool\Domain\Identity\Repository\UserRepository;
use Nurschool\Application\Identity\Contract\PasswordHasher;
use Nurschool\Application\Identity\Validation\SuperAdminCredentialsValidator;
use Nurschool\Application\Identity\Exception\InvalidIdentityInput;

final readonly class ResetPasswordHandler
{
    public function __construct(
        private ClockInterface $clock,
        private IdentityPersistence $persistence,
        private UserRepository $users,
        private PasswordHasher $hasher,
        private SuperAdminCredentialsValidator $credentials,
    ) {
    }

    public function handle(ResetPasswordCommand $command): void
    {
        try {
            $password = $this->credentials->password($command->password);
        } catch (\InvalidArgumentException $exception) {
            throw new InvalidPasswordException('Invalid password.', $exception);
        }
        $token = $command->token;
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            throw new InvalidIdentityInput('Invalid password reset token.');
        }
        $user = $this->users->findUserByPasswordResetToken($token, $this->clock->now());
        if (null === $user) {
            throw new InvalidIdentityInput('Password reset token is expired or consumed.');
        }
        $passwordHashed = $this->hasher->hash($user, $password);
        if ($this->users->consumePasswordResetToken($token, $passwordHashed, $this->clock->now()) !== 1) {
            throw new InvalidIdentityInput('Password reset token is expired or consumed.');
        }
        // The conditional update bypasses Doctrine's managed entity state.
        $this->persistence->refresh($user);
    }
}
