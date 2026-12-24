<?php

namespace Nurschool\Tests\Unit\Mail\Resend\Transport;

use Nurschool\Infrastructure\Notification\Resend\Transport\Exception\PermanentTransportException;
use Nurschool\Infrastructure\Notification\Resend\Transport\ResendTransport;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class ResendTransportTest extends TestCase
{
    public function testSendsRenderedContentToTheEnvelopeRecipient(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url, array $options): MockResponse {
            self::assertSame('POST', $method);
            self::assertSame('https://api.resend.com/emails', $url);
            self::assertSame([
                'from' => 'school@example.com',
                'to' => ['override@example.com'],
                'subject' => 'Verify',
                'html' => '<p>Verify</p>',
                'text' => 'Verify',
            ], json_decode($options['body'], true, flags: JSON_THROW_ON_ERROR));

            return new MockResponse('{"id":"resend-id"}');
        });
        $email = (new Email())->from('school@example.com')->to('original@example.com')
            ->subject('Verify')->html('<p>Verify</p>')->text('Verify');
        $envelope = new Envelope(new Address('school@example.com'), [new Address('override@example.com')]);

        self::assertSame('resend-id', (new ResendTransport($client, 'test-key'))->send($email, $envelope)?->getMessageId());
    }

    public function testMissingKeyFailsBeforeContactingResend(): void
    {
        $client = new MockHttpClient();
        $email = (new Email())->from('school@example.com')->to('user@example.com')->text('Verify');

        $this->expectException(PermanentTransportException::class);
        try {
            (new ResendTransport($client, ''))->send($email);
        } finally {
            self::assertSame(0, $client->getRequestsCount());
        }
    }
}
