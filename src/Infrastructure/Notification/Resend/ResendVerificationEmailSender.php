<?php

namespace Nurschool\Infrastructure\Notification\Resend;

use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Nurschool\Application\Notification\Contract\VerificationEmailSender;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;

final readonly class ResendVerificationEmailSender implements VerificationEmailSender
{
    public function __construct(
        private MailerInterface $mailer,
        private Environment $twig,
        private TranslatorInterface $translator,
        #[Autowire('%env(REGISTRATION_BASE_URL)%')] private string $baseUrl,
        #[Autowire('%env(MAILER_FROM)%')] private string $sender,
        #[Autowire('%env(REGISTRATION_TTL)%')] private string $ttl,
    ) {
    }

    public function send(string $recipient, string $token, string $locale): void
    {
        // The configured origin prevents untrusted Host headers from entering verification emails.
        $url = rtrim($this->baseUrl, '/').'/verify-account?_locale='.rawurlencode($locale).'#'.$token;
        $subject = $this->translator->trans('verification.subject', [], 'emails', $locale);
        $intro = $this->translator->trans('verification.intro', [], 'emails', $locale);
        $expiry = $this->translator->trans('expiry', ['%ttl%' => $this->ttl], 'emails', $locale);
        $html = $this->twig->render('notification/email/verification.html.twig', compact('locale', 'subject', 'intro', 'expiry', 'url'));
        $email = (new Email())->from($this->sender)->to($recipient)->subject($subject)
            ->html($html)->text(implode("\n\n", [$subject, $intro, $url, $expiry]));
        $email->getHeaders()->addIdHeader('Message-ID', bin2hex(random_bytes(16)).'@nurschool');
        $email->ensureValidity();
        $this->mailer->send($email);
    }
}
