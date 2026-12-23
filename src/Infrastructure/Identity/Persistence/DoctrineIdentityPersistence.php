<?php

namespace Nurschool\Infrastructure\Identity\Persistence;

use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Nurschool\Application\Identity\Contract\IdentityPersistence;
use Nurschool\Application\Identity\Exception\DuplicateIdentity;
use Nurschool\Application\Identity\Exception\IdentityPersistenceFailure;
use Nurschool\Domain\Identity\Entity\User;

final readonly class DoctrineIdentityPersistence implements IdentityPersistence
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function transaction(callable $operation): void
    {
        try {
            // Email enqueueing uses the same connection and commits with the account changes.
            $this->entityManager->wrapInTransaction($operation);
        } catch (UniqueConstraintViolationException $exception) {
            throw new DuplicateIdentity('An identity uniqueness constraint was violated.', 0, $exception);
        } catch (Exception $exception) {
            throw new IdentityPersistenceFailure('Identity persistence failed.', 0, $exception);
        }
    }

    public function add(User $user): void
    {
        $this->entityManager->persist($user);
    }

    public function flush(): void
    {
        $this->entityManager->flush();
    }

    public function refresh(User $user): void
    {
        $this->entityManager->refresh($user);
    }
}
