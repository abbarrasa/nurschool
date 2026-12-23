<?php

namespace Nurschool\Infrastructure\Identity\Security;

use Nurschool\Domain\Identity\Entity\User;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class SecurityUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    private ?User $user;
    private string $identifier;

    public function __construct(User $user)
    {
        $this->user = $user;
        $this->identifier = $user->getUserIdentifier();
    }

    /** @return array{identifier: string} */
    public function __serialize(): array
    {
        return ['identifier' => $this->identifier];
    }

    /** @param array{identifier: string} $data */
    public function __unserialize(array $data): void
    {
        $this->identifier = $data['identifier'];
        $this->user = null;
    }

    public function domainUser(): User
    {
        return $this->user ?? throw new \LogicException('The security user must be refreshed before accessing its domain user.');
    }

    public function getUserIdentifier(): string
    {
        return $this->identifier;
    }

    public function getPassword(): ?string
    {
        return $this->user?->getPassword();
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return $this->user?->getRoles() ?? [];
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }
}
