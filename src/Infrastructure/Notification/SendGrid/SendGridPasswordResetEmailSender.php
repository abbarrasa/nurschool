<?php

namespace Nurschool\Infrastructure\Notification\SendGrid;

use Nurschool\Infrastructure\Notification\SendGrid\Message\DynamicTemplateEmail;
use Nurschool\Infrastructure\Notification\SendGrid\Template\SendGridTemplateProvider;
use Nurschool\Application\Notification\Contract\PasswordResetEmailSender;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;

final readonly class SendGridPasswordResetEmailSender implements PasswordResetEmailSender
{
    public function __construct(
        private MailerInterface $mailer,
        private SendGridTemplateProvider $templates,
        #[Autowire('%env(PASSWORD_RESET_BASE_URL)%')] private string $baseUrl,
        #[Autowire('%env(MAILER_FROM)%')] private string $sender,
    ) {
    }

    public function send(string $recipient, string $token, string $locale, int $ttl): void
    {
        if ($ttl < 1) {
            throw new \InvalidArgumentException('Password reset lifetime must be a positive number of seconds.');
        }
        // The configured origin prevents untrusted Host headers from entering password reset emails.
        $url = rtrim($this->baseUrl, '/').'/reset-password?_locale='.rawurlencode($locale).'#'.$token;
        $email = (new DynamicTemplateEmail(
            $this->templates->getTemplateId($locale, 'password_reset'),
            ['url' => $url, 'ttl' => $ttl, 'locale' => $locale],
        ))->from($this->sender)->to($recipient);
        $email->ensureValidity();
        $this->mailer->send($email);
    }
}
