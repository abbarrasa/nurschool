<?php

namespace Nurschool\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Nurschool\Domain\Identity\Entity\{Role, User};
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class IdentityAssociationsTest extends KernelTestCase
{
    public function testRoleAssociationSurvivesHydrationAndChanges(): void
    {
        self::bootKernel();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('pdo_sqlite', $em->getConnection()->getParams()['driver']);
        $schema = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);

        $user = (new User())->setEmail('association@example.com')->setPassword('test-hash');
        $nurse = (new Role())->setName('ROLE_NURSE')->setTranslationId('role.nurse');
        $admin = (new Role())->setName('ROLE_ADMIN')->setTranslationId('role.admin');
        $nurse->addUser($user)->addUser($user);
        self::assertSame([$user], $nurse->getUsers());
        $em->persist($user);
        $em->persist($nurse);
        $em->persist($admin);
        $em->flush();
        $userId = $user->getId();
        $nurseId = $nurse->getId();
        $adminId = $admin->getId();
        $em->clear();

        $user = $em->find(User::class, $userId);
        $nurse = $em->find(Role::class, $nurseId);
        $admin = $em->find(Role::class, $adminId);
        self::assertSame(['ROLE_NURSE'], $user->getRoles());
        self::assertSame([$user], $nurse->getUsers());
        $nurse->removeUser($user);
        $user->addRole($admin)->addRole($admin);
        $em->flush();
        $em->clear();

        self::assertSame(['ROLE_ADMIN'], $em->find(User::class, $userId)->getRoles());
        self::assertSame([], $em->find(Role::class, $nurseId)->getUsers());
        self::assertCount(1, $em->find(Role::class, $adminId)->getUsers());
    }
}
