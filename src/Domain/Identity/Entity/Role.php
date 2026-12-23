<?php

namespace Nurschool\Domain\Identity\Entity;

class Role
{
    /** @var int|null Populated by Doctrine from the generated database identifier. @phpstan-ignore property.unusedType (Doctrine hydrates this mapped field.) */
    private ?int $id = null;

    /** @var string|null Hydrated by Doctrine. */
    private ?string $name = null;

    /** @var string|null Hydrated by Doctrine. */
    private ?string $translationId = null;

    /**
     * @var array<int, User>|(\Traversable<int, User>&\ArrayAccess<int, User>)
     */
    private array|(\Traversable&\ArrayAccess) $users = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getTranslationId(): ?string
    {
        return $this->translationId;
    }

    public function setTranslationId(string $translationId): static
    {
        $this->translationId = $translationId;

        return $this;
    }

    /**
     * @return list<User>
     */
    public function getUsers(): array
    {
        return array_values(is_array($this->users) ? $this->users : iterator_to_array($this->users));
    }

    public function addUser(User $user): static
    {
        foreach ($this->users as $existingUser) {
            if ($existingUser === $user) {
                return $this;
            }
        }
        $this->users[] = $user;
        $user->addRole($this);

        return $this;
    }

    public function removeUser(User $user): static
    {
        foreach ($this->users as $key => $existingUser) {
            if ($existingUser === $user) {
                unset($this->users[$key]);
                $user->removeRole($this);
                break;
            }
        }

        return $this;
    }
}
