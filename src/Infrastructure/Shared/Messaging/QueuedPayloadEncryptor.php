<?php

namespace Nurschool\Infrastructure\Shared\Messaging;

use Doctrine\DBAL\Connection;
use Nurschool\Infrastructure\Shared\Encryption\PayloadCipher;
use Nurschool\Application\Shared\Messaging\EncryptLegacyQueuedMessages;

/** Encrypt legacy rows atomically without deserializing their contents. */
final readonly class QueuedPayloadEncryptor implements EncryptLegacyQueuedMessages
{
    public function __construct(private Connection $connection, private PayloadCipher $cipher)
    {
    }

    public function encryptExisting(): int
    {
        $encrypted = 0;
        $this->connection->transactional(function () use (&$encrypted): void {
            $lastId = 0;
            do {
                $rows = $this->connection->fetchAllAssociative("SELECT id, body, headers FROM messenger_messages WHERE queue_name IN ('sendgrid', 'failed') AND id > ? ORDER BY id LIMIT 100", [$lastId]);
                foreach ($rows as $row) {
                    $lastId = (int) $row['id'];
                    if (str_starts_with($row['body'], 'v1:')) {
                        // Validate the key rather than silently skipping unreadable messages.
                        $this->cipher->decrypt($row['body']);
                        continue;
                    }
                    $headers = json_decode($row['headers'], true, flags: JSON_THROW_ON_ERROR);
                    if (!is_array($headers)) {
                        throw new \UnexpectedValueException('Invalid legacy queue headers.');
                    }
                    foreach ($headers as $name => $value) {
                        if (!is_string($name) || !is_string($value)) {
                            throw new \UnexpectedValueException('Invalid legacy queue headers.');
                        }
                    }
                    // Wrap serialized bytes without instantiating legacy PHP objects.
                    $body = $this->cipher->encrypt(json_encode(['body' => $row['body'], 'headers' => $headers], JSON_THROW_ON_ERROR));
                    $encrypted += $this->connection->executeStatement(
                        'UPDATE messenger_messages SET body = ?, headers = ? WHERE id = ? AND body = ?',
                        [$body, '[]', $lastId, $row['body']],
                    );
                }
            } while (count($rows) === 100);
        });

        return $encrypted;
    }
}
