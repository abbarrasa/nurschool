<?php

namespace Nurschool\Application\Shared\Messaging;

interface EncryptLegacyQueuedMessages
{
    public function encryptExisting(): int;
}
