<?php

namespace Nurschool\Application\Notification\Contract;

interface PasswordResetEmailSender
{
    public function send(string $recipient, string $token, string $locale, int $ttl): void;
}
