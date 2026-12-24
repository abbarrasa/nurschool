<?php

namespace Nurschool\Infrastructure\Notification\Resend;

use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Nurschool\Application\Notification\Contract\PasswordResetEmailSender;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;

final readonly class ResendPasswordResetEmailSender implements PasswordResetEmailSender
{
    public function __construct(
        private MailerInterface $mailer,
        private Environment $twig,
        private TranslatorInterface $translator,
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
        $subject = $this->translator->trans('password_reset.subject', [], 'emails', $locale);
        $intro = $this->translator->trans('password_reset.intro', [], 'emails', $locale);
        $expiry = $this->translator->trans('expiry', ['%ttl%' => $ttl], 'emails', $locale);
        $html = $this->twig->render('notification/email/password_reset.html.twig', compact('locale', 'subject', 'intro', 'expiry', 'url'));
        $email = (new Email())->from($this->sender)->to($recipient)->subject($subject)
            ->html($html)->text(implode("\n\n", [$subject, $intro, $url, $expiry]));
        $email->getHeaders()->addIdHeader('Message-ID', bin2hex(random_bytes(16)).'@nurschool');
        $email->ensureValidity();
        $this->mailer->send($email);
    }
}
