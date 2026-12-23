<?php

namespace Nurschool\Presentation\Identity\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Nurschool\Presentation\Identity\ApiResource\CurrentUser;
use Nurschool\Application\Identity\Query\{GetCurrentUserHandler, GetCurrentUserQuery};
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** @implements ProviderInterface<CurrentUser> */
final readonly class CurrentUserProvider implements ProviderInterface
{
    public function __construct(private GetCurrentUserHandler $handler)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CurrentUser
    {
        $user = $this->handler->handle(new GetCurrentUserQuery());
        if ($user === null) {
            throw new AccessDeniedException();
        }
        return new CurrentUser($user->email);
    }
}
