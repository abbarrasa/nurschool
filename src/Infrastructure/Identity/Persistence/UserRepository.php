<?php

namespace Nurschool\Infrastructure\Identity\Persistence;

use Nurschool\Domain\Identity\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\DBAL\Exception;
use Nurschool\Application\Identity\Exception\IdentityPersistenceFailure;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements \Nurschool\Domain\Identity\Repository\UserRepository
{
    public function findByEmail(string $email): ?User
    {
        try {
            return $this->findOneBy(['email' => $email]);
        } catch (Exception $exception) {
            throw new IdentityPersistenceFailure('Identity lookup failed.', 0, $exception);
        }
    }

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function save(User $user): void
    {
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function findUserByPasswordResetToken(#[\SensitiveParameter] string $token, \DateTimeImmutable $now): ?User
    {
        return $this->createQueryBuilder('u')
            ->where('u.passwordResetHash = :hash')
            ->andWhere('u.passwordResetExpiresAt > :now')
            ->setParameter('hash', hash('sha256', $token))
            ->setParameter('now', $now)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /** Consume the token and update the password atomically to prevent concurrent reuse. */
    public function consumePasswordResetToken(#[\SensitiveParameter] string $token, string $passwordHash, \DateTimeImmutable $now): int
    {
        return $this->getEntityManager()->createQuery('UPDATE '.User::class.' u SET u.password = :password, u.passwordResetHash = NULL, u.passwordResetExpiresAt = NULL WHERE u.passwordResetHash = :hash AND u.passwordResetExpiresAt > :now')
            ->setParameter('password', $passwordHash)
            ->setParameter('hash', hash('sha256', $token))
            ->setParameter('now', $now)
            ->execute();
    }

    public function consumeVerificationToken(string $token): int
    {
        return $this->getEntityManager()->createQuery('UPDATE '.User::class.' u SET u.verified = true, u.verificationHash = NULL, u.verificationExpiresAt = NULL WHERE u.verificationHash = :hash AND u.verified = false AND u.verificationExpiresAt > :now')
            ->setParameter('hash', hash('sha256', $token))
            ->setParameter('now', new \DateTimeImmutable())->execute();
    }
}
