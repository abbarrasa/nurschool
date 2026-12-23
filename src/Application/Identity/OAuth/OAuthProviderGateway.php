<?php

namespace Nurschool\Application\Identity\OAuth;

interface OAuthProviderGateway
{
    public function authorizationUrl(string $provider, string $state): string;

    /** @return array{subject: string, email: string} */
    public function identity(string $provider, #[\SensitiveParameter] string $code): array;
}
