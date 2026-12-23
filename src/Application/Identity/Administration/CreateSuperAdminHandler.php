<?php

namespace Nurschool\Application\Identity\Administration;

use Nurschool\Application\Identity\Contract\{IdentityPersistence, PasswordHasher};
use Nurschool\Application\Identity\Exception\IdentityConflict;
use Nurschool\Application\Identity\Validation\SuperAdminCredentialsValidator;
use Nurschool\Domain\Identity\Entity\User;
use Nurschool\Domain\Identity\Repository\{RoleRepository, UserRepository};

final readonly class CreateSuperAdminHandler
{
    public function __construct(
        private UserRepository $users,
        private RoleRepository $roles,
        private IdentityPersistence $persistence,
        private PasswordHasher $hasher,
        private SuperAdminCredentialsValidator $credentials,
    ) {
    }

    public function handle(CreateSuperAdminCommand $command): void
    {
        $email = $this->credentials->email($command->email);
        $password = $this->credentials->password($command->password);
        if ($this->users->findByEmail($email) !== null) {
            throw new IdentityConflict('A user with this email already exists. The account has not been modified.');
        }
        $role = $this->roles->findByName('ROLE_SUPER_ADMIN');
        if ($role === null) {
            throw new \RuntimeException('The super administrator role does not exist.');
        }
        $user = (new User())->setEmail($email)->markVerified()->addRole($role);
        $user->setPassword($this->hasher->hash($user, $password));
        $this->persistence->transaction(function () use ($user): void {
            $this->persistence->add($user);
        });
    }
}
