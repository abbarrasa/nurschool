<?php

namespace Nurschool\Infrastructure\Identity\Security;

use Nurschool\Infrastructure\Identity\Persistence\UserRepository;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/** @implements UserProviderInterface<SecurityUser> */
final readonly class DomainUserProvider implements UserProviderInterface, PasswordUpgraderInterface
{
    public function __construct(private UserRepository $users)
    {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = $this->users->findOneBy(['email' => strtolower(trim($identifier))]);
        if ($user === null) {
            $exception = new UserNotFoundException('User was not found.');
            $exception->setUserIdentifier($identifier);
            throw $exception;
        }

        return new SecurityUser($user);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof SecurityUser) {
            throw new \InvalidArgumentException(sprintf('Unsupported user class "%s".', $user::class));
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return is_a($class, SecurityUser::class, true);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof SecurityUser) {
            throw new \InvalidArgumentException(sprintf('Unsupported user class "%s".', $user::class));
        }

        $domainUser = $user->domainUser();
        $domainUser->setPassword($newHashedPassword);
        $this->users->save($domainUser);
    }
}
