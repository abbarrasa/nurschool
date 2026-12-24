<?php

namespace Nurschool\Infrastructure\Notification\Resend\Transport;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mailer\Exception\UnsupportedSchemeException;
use Symfony\Component\Mailer\Transport\AbstractTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class ResendTransportFactory extends AbstractTransportFactory
{
    private string $apiKey = '';

    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setApiKey(#[\Symfony\Component\DependencyInjection\Attribute\Autowire('%env(RESEND_API_KEY)%')] #[\SensitiveParameter] string $apiKey): void
    {
        $this->apiKey = $apiKey;
    }

    public function create(Dsn $dsn): TransportInterface
    {
        if (!$this->supports($dsn)) {
            throw new UnsupportedSchemeException($dsn, 'resend+api', $this->getSupportedSchemes());
        }
        if ($dsn->getHost() !== 'default' || $dsn->getPort() !== null || $dsn->getPassword() !== null) {
            throw new \InvalidArgumentException('Use resend+api://default for email delivery.');
        }
        return new ResendTransport($this->client ?? HttpClient::create(), $this->apiKey, $this->dispatcher, $this->logger);
    }

    /** @return list<string> */
    protected function getSupportedSchemes(): array
    {
        return ['resend+api'];
    }
}
