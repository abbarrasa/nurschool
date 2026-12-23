<?php

namespace Nurschool\Infrastructure\Identity\Security;

use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\{UserCheckerInterface, UserInterface};

final class VerifiedUserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
    }

    public function checkPostAuth(UserInterface $user, ?\Symfony\Component\Security\Core\Authentication\Token\TokenInterface $token = null): void
    {
        if ($user instanceof SecurityUser && !$user->domainUser()->isVerified()) {
            throw new CustomUserMessageAccountStatusException('Account verification is required.');
        }
    }
}
