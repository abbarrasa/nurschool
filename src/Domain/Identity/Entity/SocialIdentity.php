<?php

namespace Nurschool\Domain\Identity\Entity;


class SocialIdentity
{
    /** @var int|null Populated by Doctrine from the generated database identifier. @phpstan-ignore property.unusedType (Doctrine hydrates this mapped field.) */
    private ?int $id = null;

    public function __construct(
        private readonly string $provider,
        private readonly string $subject,
        private User $user,
    ) {
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
