<?php

namespace Nurschool\Application\Identity\PasswordReset;

use Psr\Clock\ClockInterface;
use Nurschool\Application\Identity\Contract\PasswordResetRequestLimiter;
use Nurschool\Application\Identity\Exception\PasswordResetRequestLimitExceeded;
use Nurschool\Application\Identity\Contract\IdentityPersistence;
use Psr\Log\LoggerInterface;
use Nurschool\Application\Notification\Contract\PasswordResetEmailSender;
use Nurschool\Domain\Identity\Repository\UserRepository;
use Nurschool\Application\Identity\Validation\SuperAdminCredentialsValidator;
use Nurschool\Application\Identity\Exception\InvalidIdentityInput;

final readonly class RequestPasswordResetHandler
{
    public function __construct(
        private ClockInterface $clock,
        private PasswordResetPolicy $policy,
        private PasswordResetRequestLimiter $requests,
        private IdentityPersistence $persistence,
        private UserRepository $users,
        private SuperAdminCredentialsValidator $credentials,
        private PasswordResetEmailSender $sender,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(RequestPasswordResetCommand $command): void
    {
        try {
            $email = strtolower($this->credentials->email($command->email));
        } catch (\InvalidArgumentException $exception) {
            throw new InvalidIdentityInput('Invalid email address.', $exception);
        }
        // Unknown accounts consume the same quota to avoid revealing account existence.
        $retryAfter = $this->requests->consume($email);
        if ($retryAfter > 0) {
            throw new PasswordResetRequestLimitExceeded($retryAfter);
        }
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            return;
        }
        $token = bin2hex(random_bytes(32));
        $user->requirePasswordReset(hash('sha256', $token), $this->clock->now()->modify('+'.$this->policy->ttl.' seconds'));
        $locale = $command->locale;
        // The reset token and Doctrine email queue share one transaction.
        try {
            $this->persistence->transaction(function () use ($email, $token, $locale): void {
                $this->persistence->flush();
                $this->sender->send($email, $token, $locale, $this->policy->ttl);
            });
        } catch (\Throwable $exception) {
            // Doctrine rolls back before rethrowing. Keep delivery outages from revealing accounts.
            // Exception messages and traces can contain recipients, tokens or serialized payloads.
            $this->logger->error('Password reset delivery failed; the transaction was rolled back.', [
                'failure_type' => $exception::class,
            ]);
        }
    }
}
