<?php

namespace Nurschool\Application\Notification\Contract;

interface VerificationEmailSender
{
    public function send(string $recipient, string $token, string $locale): void;
}
