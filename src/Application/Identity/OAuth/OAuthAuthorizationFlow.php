<?php

namespace Nurschool\Application\Identity\OAuth;

interface OAuthAuthorizationFlow
{
    public function begin(string $provider): string;

    public function consume(string $provider, mixed $state): void;
}
