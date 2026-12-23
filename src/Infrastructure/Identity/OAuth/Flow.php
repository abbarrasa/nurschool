<?php

namespace Nurschool\Infrastructure\Identity\OAuth;

use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Nurschool\Application\Identity\OAuth\OAuthAuthorizationFlow;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class Flow implements OAuthAuthorizationFlow
{
    public function __construct(private RequestStack $requests)
    {
    }

    public function begin(string $provider): string
    {
        $state = bin2hex(random_bytes(32));
        $this->session()->set('oauth_attempt', ['provider' => $provider, 'state' => $state, 'expires' => time() + 600]);
        return $state;
    }

    public function consume(string $provider, mixed $state): void
    {
        $attempt = $this->session()->remove('oauth_attempt');
        if (!is_array($attempt) || ($attempt['provider'] ?? null) !== $provider
            || !is_string($state) || !is_string($attempt['state'] ?? null)
            || !hash_equals($attempt['state'], $state) || ($attempt['expires'] ?? 0) < time()) {
            throw new \RuntimeException('OAuth state is invalid or expired.');
        }
    }

    private function session(): SessionInterface
    {
        return ($this->requests->getCurrentRequest() ?? throw new \LogicException('An HTTP request is required.'))->getSession();
    }
}
