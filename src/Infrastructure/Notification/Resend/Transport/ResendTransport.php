<?php

namespace Nurschool\Infrastructure\Notification\Resend\Transport;

use Symfony\Component\Mime\Email;
use Nurschool\Infrastructure\Notification\Resend\Transport\Exception\PermanentTransportException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeException;
use Symfony\Component\Mime\RawMessage;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class ResendTransport extends AbstractTransport
{
    public function __construct(
        private readonly HttpClientInterface $client,
        #[\SensitiveParameter] private readonly string $apiKey,
        ?EventDispatcherInterface $dispatcher = null,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($dispatcher, $logger);
    }

    public function __toString(): string
    {
        return 'resend+api://default';
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        try {
            return parent::send($message, $envelope);
        } catch (MimeException | \InvalidArgumentException | \JsonException) {
            // Invalid local content cannot be repaired by a retry. Do not retain sensitive data.
            throw new PermanentTransportException('The Resend email is invalid.');
        }
    }

    protected function doSend(SentMessage $message): void
    {
        $email = $message->getOriginalMessage();
        if (!$email instanceof Email) {
            throw new PermanentTransportException('This transport only supports emails.');
        }
        if (trim($this->apiKey) === '') {
            throw new PermanentTransportException('Resend API key is not configured.');
        }
        $payload = $this->getPayload($email, $message->getEnvelope());
        try {
            $response = $this->client->request('POST', 'https://api.resend.com/emails', [
                'auth_bearer' => $this->apiKey,
                'timeout' => 10,
                'max_duration' => 30,
                'max_redirects' => 0,
                'json' => $payload,
                'headers' => ['Idempotency-Key' => $email->getHeaders()->get('Message-ID')?->getBodyAsString() ?? $message->getMessageId()],
            ]);
            $status = $response->getStatusCode();
            if ($status === 200) {
                $id = $response->toArray(false)['id'] ?? null;
                if (is_string($id)) {
                    $message->setMessageId($id);
                }
            }
            $response->cancel();
        } catch (TransportExceptionInterface | \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface) {
            // Network errors are retryable; HTTP debug information may contain credentials.
            throw new TransportException('Resend could not be reached.');
        }
        if ($status === 200) {
            return;
        }
        if ($status === 408 || $status === 429 || $status >= 500) {
            // Do not use RecoverableExceptionInterface: it bypasses the retry limit.
            throw new TransportException(sprintf('Resend temporarily rejected the email (HTTP %d).', $status));
        }
        throw new PermanentTransportException(sprintf('Resend rejected the email (HTTP %d).', $status));
    }

    /** @return array<string, mixed> */
    private function getPayload(Email $email, Envelope $envelope): array
    {
        if (count($envelope->getRecipients()) !== 1 || count($email->getFrom()) !== 1) {
            throw new PermanentTransportException('Transactional email requires one sender and one recipient.');
        }

        return array_filter([
            'from' => $email->getFrom()[0]->toString(),
            'to' => array_map(static fn (Address $address): string => $address->getAddress(), $envelope->getRecipients()),
            'subject' => $email->getSubject(),
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
        ], static fn (mixed $value): bool => $value !== null);
    }
}
