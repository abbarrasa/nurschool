<?php

namespace Nurschool\Tests\Integration;

use Doctrine\DBAL\Connection;
use Nurschool\Infrastructure\Notification\SendGrid\Message\DynamicTemplateEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\Event\SentMessageEvent;
use Symfony\Component\Mailer\Event\FailedMessageEvent;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\EventListener\StopWorkerOnMessageLimitListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Worker;

final class SendGridQueueTest extends KernelTestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection = self::getContainer()->get(Connection::class);
        self::assertSame('pdo_sqlite', $this->connection->getParams()['driver']);
        $this->connection->executeStatement('DROP TABLE IF EXISTS messenger_messages');
        // Queue behavior uses SQLite; the production migration is exercised separately on MariaDB.
        self::getContainer()->get('messenger.transport.sendgrid')->setup();
    }

    private function queue(): void
    {
        self::getContainer()->get(MailerInterface::class)->send((new DynamicTemplateEmail(
            'd-'.str_repeat('a', 32), ['url' => 'https://school.example/#token'],
        ))->from('school@example.com')->to('ana@example.com'));
    }

    private function assertEncryptedStorage(): void
    {
        $rows = $this->connection->fetchAllAssociative('SELECT body, headers FROM messenger_messages');
        self::assertNotEmpty($rows);
        foreach ($rows as $row) {
            self::assertStringStartsWith('v1:', $row['body']);
            self::assertStringNotContainsString('https://school.example/#token', $row['body'].$row['headers']);
            self::assertStringNotContainsString('ana@example.com', $row['body'].$row['headers']);
            self::assertStringNotContainsString('dynamic_template_data', $row['body'].$row['headers']);
            self::assertSame([], json_decode($row['headers'], true, flags: JSON_THROW_ON_ERROR));
        }
    }

    private function consume(): void
    {
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $listener = new StopWorkerOnMessageLimitListener(1);
        $dispatcher->addSubscriber($listener);
        try {
            (new Worker(['sendgrid' => self::getContainer()->get('messenger.transport.sendgrid')],
                self::getContainer()->get(MessageBusInterface::class), $dispatcher))->run(['sleep' => 1000, 'time_limit' => 2]);
        } finally {
            $dispatcher->removeSubscriber($listener);
        }
    }

    private function fakeHttp(int $status): MockHttpClient
    {
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use ($status): MockResponse {
            self::assertSame('POST', $method);
            self::assertSame('https://api.sendgrid.com/v3/mail/send', $url);
            $payload = json_decode($options['body'], true, flags: JSON_THROW_ON_ERROR);
            self::assertSame(['url' => 'https://school.example/#token'], $payload['personalizations'][0]['dynamic_template_data']);
            return new MockResponse('', ['http_code' => $status]);
        });
        self::getContainer()->set('test.sendgrid_http_client', $http);
        return $http;
    }

    public function testDispatchPersistsWithoutSendingAndWorkerAcknowledges(): void
    {
        $http = $this->fakeHttp(202);
        $events = [];
        $sent = [];
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $dispatcher->addListener(MessageEvent::class, static function (MessageEvent $event) use (&$events): void {
            $events[] = $event->isQueued();
        });
        $dispatcher->addListener(SentMessageEvent::class, static function (SentMessageEvent $event) use (&$sent): void {
            $sent[] = $event;
        });
        $this->queue();
        $this->assertEncryptedStorage();
        self::assertSame([true], $events);
        $queued = iterator_to_array(self::getContainer()->get('messenger.transport.sendgrid')->all(), false)[0]->getMessage();
        self::assertInstanceOf(SendEmailMessage::class, $queued);
        $email = $queued->getMessage();
        self::assertInstanceOf(DynamicTemplateEmail::class, $email);
        self::assertSame('d-'.str_repeat('a', 32), $email->getTemplateId());
        self::assertSame(['url' => 'https://school.example/#token'], $email->getTemplateData());
        self::assertNull($email->getTextBody());
        self::assertNull($email->getHtmlBody());
        self::assertNull($email->getSubject());
        self::assertSame(0, $http->getRequestsCount());
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM messenger_messages'));
        $this->consume();
        self::assertSame(1, $http->getRequestsCount());
        self::assertSame([true, false], $events);
        self::assertCount(1, $sent);
        self::assertStringContainsString('MIME-Version:', $sent[0]->getMessage()->toString());
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM messenger_messages'));
    }

    public function testRollbackRemovesQueuedMessage(): void
    {
        $this->connection->beginTransaction();
        $this->queue();
        $this->assertEncryptedStorage();
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM messenger_messages'));
        $this->connection->rollBack();
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM messenger_messages'));
    }

    public function testPermanentFailureMovesDirectlyToFailedQueue(): void
    {
        $http = $this->fakeHttp(401);
        $failures = [];
        self::getContainer()->get('event_dispatcher')->addListener(FailedMessageEvent::class, static function (FailedMessageEvent $event) use (&$failures): void {
            $failures[] = $event;
        });
        $this->queue();
        $this->assertEncryptedStorage();
        $this->consume();
        self::assertSame(1, $http->getRequestsCount());
        self::assertCount(1, $failures);
        self::assertInstanceOf(\Symfony\Component\Mailer\Exception\TransportExceptionInterface::class, $failures[0]->getError());
        self::assertSame('failed', $this->connection->fetchOne('SELECT queue_name FROM messenger_messages'));
        $this->assertEncryptedStorage();
        self::assertSame(1, self::getContainer()->get('messenger.transport.failed')->getMessageCount());
    }

    public function testTransientFailureRetriesThreeTimesThenMovesToFailedQueue(): void
    {
        $http = $this->fakeHttp(503);
        $this->queue();
        $this->assertEncryptedStorage();
        for ($attempt = 1; $attempt <= 4; ++$attempt) {
            $this->connection->executeStatement("UPDATE messenger_messages SET available_at = '2000-01-01 00:00:00'");
            $this->consume();
            self::assertSame($attempt, $http->getRequestsCount());
            self::assertSame($attempt === 4 ? 'failed' : 'sendgrid', $this->connection->fetchOne('SELECT queue_name FROM messenger_messages'));
            $this->assertEncryptedStorage();
            if ($attempt < 4) {
                $this->connection->executeStatement("UPDATE messenger_messages SET available_at = '2000-01-01 00:00:00'");
                $envelope = iterator_to_array(self::getContainer()->get('messenger.transport.sendgrid')->all(), false)[0];
                self::assertSame($attempt, RedeliveryStamp::getRetryCountFromEnvelope($envelope));
            }
        }
    }
}
