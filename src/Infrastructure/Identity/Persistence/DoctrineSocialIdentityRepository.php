<?php

namespace Nurschool\Infrastructure\Identity\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Nurschool\Domain\Identity\Entity\SocialIdentity;
use Nurschool\Domain\Identity\Repository\SocialIdentityRepository;

final readonly class DoctrineSocialIdentityRepository implements SocialIdentityRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function findByProviderAndSubject(string $provider, string $subject): ?SocialIdentity
    {
        return $this->entityManager->getRepository(SocialIdentity::class)->findOneBy([
            'provider' => $provider,
            'subject' => $subject,
        ]);
    }

    public function add(SocialIdentity $identity): void
    {
        $this->entityManager->persist($identity);
    }
}
