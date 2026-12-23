<?php

namespace Nurschool\Application\Identity\Registration;

use Nurschool\Application\Identity\Exception\DuplicateIdentity;
use Nurschool\Application\Identity\Contract\IdentityPersistence;
use Nurschool\Domain\Identity\Entity\User;
use Nurschool\Application\Identity\Contract\PasswordHasher;
use Nurschool\Application\Notification\Contract\VerificationEmailSender;
use Nurschool\Domain\Identity\Repository\{RoleRepository, UserRepository};
use Nurschool\Application\Identity\Validation\SuperAdminCredentialsValidator;
use Nurschool\Application\Identity\Exception\{IdentityConflict, InvalidIdentityInput};

final readonly class RegisterUserHandler
{
    public function __construct(
        private IdentityPersistence $persistence,
        private UserRepository $users,
        private RoleRepository $roles,
        private PasswordHasher $hasher,
        private SuperAdminCredentialsValidator $credentials,
        private VerificationEmailSender $sender,
        private int $ttl,
    ) {
    }

    public function handle(RegisterUserCommand $command): void
    {
        try {
            $email = strtolower($this->credentials->email($command->email));
            $password = $this->credentials->password($command->password);
        } catch (\InvalidArgumentException $exception) {
            throw new InvalidIdentityInput('Invalid registration credentials.', $exception);
        }
        $roles = $command->roles;
        if (!is_array($roles) || !array_is_list($roles) || count($roles) > 2) {
            throw new InvalidIdentityInput('Invalid registration roles.');
        }
        foreach ($roles as $role) {
            if (!in_array($role, ['ROLE_NURSE', 'ROLE_ADMIN'], true)) {
                throw new InvalidIdentityInput('Invalid registration role.');
            }
        }
        if ($this->users->findByEmail($email) !== null) {
            throw new IdentityConflict('Email is already registered.');
        }
        $user = (new User())->setEmail($email);
        $user->setPassword($this->hasher->hash($user, $password));
        foreach (array_unique(['ROLE_USER', ...$roles]) as $name) {
            $role = $this->roles->findByName($name);
            if ($role === null) {
                throw new \LogicException('Required registration role is missing. Run database migrations.');
            }
            $user->addRole($role);
        }
        if ($this->ttl < 1) {
            throw new \LogicException('Registration token lifetime must be positive.');
        }
        $token = bin2hex(random_bytes(32));
        $user->requireVerification(hash('sha256', $token), new \DateTimeImmutable('+'.$this->ttl.' seconds'));
        $locale = $command->locale;
        try {
            // The Doctrine queue shares this connection: account and email commit atomically.
            $this->persistence->transaction(function () use ($user, $email, $token, $locale): void {
                $this->persistence->add($user);
                $this->persistence->flush();
                $this->sender->send($email, $token, $locale);
            });
        } catch (DuplicateIdentity $exception) {
            throw new IdentityConflict('Email was registered concurrently.', $exception);
        }
    }
}
