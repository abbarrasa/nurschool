<?php

namespace Nurschool\Tests\Unit;

use Nurschool\Infrastructure\Identity\OAuth\Flow;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Session\{Session, Storage\MockArraySessionStorage};
use Symfony\Component\HttpFoundation\{Request, RequestStack};

final class OAuthFlowTest extends TestCase
{
    public function testStateCanOnlyBeConsumedOnce(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $flow = new Flow($this->requestStack($session));
        $state = $flow->begin('google');
        $flow->consume('google', $state);
        $this->expectException(\RuntimeException::class);
        $flow->consume('google', $state);
    }

    /** @dataProvider invalidAttempts */
    public function testRejectsInvalidAttempts(string $provider, int $expires, string $state): void
    {
        $session = new Session(new MockArraySessionStorage());
        $session->set('oauth_attempt', ['provider' => 'google', 'state' => 'expected', 'expires' => $expires]);
        $this->expectException(\RuntimeException::class);
        (new Flow($this->requestStack($session)))->consume($provider, $state);
    }

    private function requestStack(Session $session): RequestStack
    {
        $request = new Request();
        $request->setSession($session);
        $stack = new RequestStack();
        $stack->push($request);
        return $stack;
    }

    public static function invalidAttempts(): iterable
    {
        yield ['facebook', PHP_INT_MAX, 'expected'];
        yield ['google', 0, 'expected'];
        yield ['google', PHP_INT_MAX, 'wrong'];
    }
}
