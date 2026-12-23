<?php

namespace Nurschool\Application\Identity\OAuth;

use Nurschool\Application\Identity\Contract\IdentityPersistence;
use Nurschool\Domain\Identity\Entity\{SocialIdentity, User};
use Nurschool\Domain\Identity\Repository\{RoleRepository, SocialIdentityRepository, UserRepository};
use Nurschool\Application\Identity\Contract\PasswordHasher;

final readonly class AccountResolver
{
    public function __construct(
        private IdentityPersistence $persistence,
        private UserRepository $users,
        private RoleRepository $roles,
        private PasswordHasher $hasher,
        private SocialIdentityRepository $identities,
    )
    {
    }

    public function resolve(string $provider, string $subject, string $email): User
    {
        $identity = $this->identities->findByProviderAndSubject($provider, $subject);
        if ($identity !== null) {
            return $identity->getUser();
        }
        // Matching email alone must never grant access to an existing local account.
        if ($this->users->findByEmail($email) !== null) {
            throw new \RuntimeException('An existing account requires its original sign-in method.');
        }
        $role = $this->roles->findByName('ROLE_USER') ?? throw new \LogicException('Required user role is missing.');
        $user = (new User())->setEmail($email)->markVerified()->addRole($role);
        $user->setPassword($this->hasher->hash($user, bin2hex(random_bytes(32))));
        $this->persistence->transaction(function () use ($provider, $subject, $user): void {
            $this->persistence->add($user);
            $this->identities->add(new SocialIdentity($provider, $subject, $user));
        });
        return $user;
    }
}
