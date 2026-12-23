<?php

namespace Nurschool\Domain\Identity\Entity;

class User
{
    /** @var int|null @phpstan-ignore property.unusedType (Doctrine assigns generated identifiers.) */
    private ?int $id = null;

    /** @var string|null Hydrated by Doctrine. */
    private ?string $email = null;

    /**
     * @var string The hashed password
     */
    /** @var string|null Hydrated by Doctrine. */
    private ?string $password = null;

    /**
     * @var array<int, Role>|(\Traversable<int, Role>&\ArrayAccess<int, Role>)
     */
    private array|(\Traversable&\ArrayAccess) $roles = [];

    /** @var bool Hydrated by Doctrine. */
    private bool $verified = false;

    /** @var string|null Read and updated by Doctrine queries. */
    private ?string $verificationHash = null;

    /** @var \DateTimeImmutable|null Read and updated by Doctrine queries. */
    private ?\DateTimeImmutable $verificationExpiresAt = null;

    /** @var string|null Read and updated by Doctrine queries. */
    private ?string $passwordResetHash = null;

    /** @var \DateTimeImmutable|null Read and updated by Doctrine queries. */
    private ?\DateTimeImmutable $passwordResetExpiresAt = null;

    public function requirePasswordReset(string $hash, \DateTimeImmutable $expiresAt): void
    {
        $this->passwordResetHash = $hash;
        $this->passwordResetExpiresAt = $expiresAt;
    }

    public function getPasswordResetHash(): ?string
    {
        return $this->passwordResetHash;
    }

    public function getPasswordResetExpiresAt(): ?\DateTimeImmutable
    {
        return $this->passwordResetExpiresAt;
    }

    public function getVerificationHash(): ?string
    {
        return $this->verificationHash;
    }

    public function getVerificationExpiresAt(): ?\DateTimeImmutable
    {
        return $this->verificationExpiresAt;
    }

    public function isVerified(): bool
    {
        return $this->verified;
    }

    public function markVerified(): static
    {
        $this->verified = true;
        $this->verificationHash = null;
        $this->verificationExpiresAt = null;

        return $this;
    }

    public function requireVerification(string $hash, \DateTimeImmutable $expiresAt): void
    {
        $this->verified = false;
        $this->verificationHash = $hash;
        $this->verificationExpiresAt = $expiresAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /** @return list<string|null> */
    public function getRoles(): array
    {
        $names = [];
        foreach ($this->roles as $role) {
            $names[] = $role->getName();
        }

        return $names;
    }

    public function addRole(Role $role): static
    {
        foreach ($this->roles as $existingRole) {
            if ($existingRole === $role) {
                return $this;
            }
        }
        $this->roles[] = $role;

        return $this;
    }

    public function removeRole(Role $role): static
    {
        foreach ($this->roles as $key => $existingRole) {
            if ($existingRole === $role) {
                unset($this->roles[$key]);
                break;
            }
        }

        return $this;
    }


}
