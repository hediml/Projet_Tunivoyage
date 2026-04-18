<?php

namespace App\Service\Utilisateur;

<<<<<<< HEAD
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class MailerService
{
    public function __construct(private readonly MailerInterface $mailer)
    {
    }

    public function sendVerificationEmail(string $email, string $username, string $code): void
    {
        $message = (new Email())
            ->from(new Address('no-reply@tunivoyage.local', 'TuniVoyage'))
            ->to($email)
            ->subject('Verification de compte - TuniVoyage')
            ->html($this->verificationTemplate($username, $code));

        $this->mailer->send($message);
    }

    private function verificationTemplate(string $username, string $code): string
    {
        return sprintf(
            '<!doctype html>
            <html lang="fr">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <style>
                    body{font-family:Arial,sans-serif;background:#f4f8f4;margin:0;padding:24px;color:#1f2d1f}
                    .card{max-width:620px;margin:0 auto;background:#fff;border:1px solid #d7e7d4;border-radius:14px;padding:28px}
                    .code{display:inline-block;padding:12px 18px;border-radius:10px;background:#ecf8ec;border:1px solid #c5e3c4;font-size:28px;font-weight:700;letter-spacing:6px;color:#1f6b34}
                    .muted{color:#5b6b5b;font-size:13px;margin-top:20px}
                </style>
            </head>
            <body>
                <div class="card">
                    <h2>Bienvenue %s</h2>
                    <p>Merci d avoir cree un compte TuniVoyage.</p>
                    <p>Utilisez ce code pour verifier votre email:</p>
                    <p><span class="code">%s</span></p>
                    <p>Ce code expire dans 10 minutes.</p>
                    <p class="muted">Si vous n etes pas a l origine de cette demande, ignorez simplement cet email.</p>
                </div>
            </body>
            </html>',
            htmlspecialchars($username, ENT_QUOTES),
            htmlspecialchars($code, ENT_QUOTES)
        );
    }
}
=======
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

class MailerService {
    private $fromAddress;
    private $fromName;
    private $dsn;
    private $lastError = '';
    private $gmailAddress;

    public function __construct() {
        $this->gmailAddress = trim((string) $this->envValue('MAILER_GMAIL_ADDRESS', ''));
        $defaultFrom = $this->gmailAddress !== '' ? $this->gmailAddress : 'no-reply@tunivoyage.local';
        $this->fromAddress = $this->envValue('MAILER_FROM', $defaultFrom);
        $this->fromName = $this->envValue('MAILER_FROM_NAME', 'TuniVoyage');
        $this->dsn = trim((string) $this->envValue('MAILER_DSN', ''));

        if ($this->dsn === '' || strtolower($this->dsn) === 'null://null') {
            $this->dsn = $this->buildGmailDsn();
        }
    }

    public function sendVerificationEmail($email, $username, $code) {
        $subject = 'Verification de compte - TuniVoyage';
        $html = $this->wrapHtml(
            '<h1>Bienvenue sur TuniVoyage, ' . htmlspecialchars((string) $username, ENT_QUOTES, 'UTF-8') . '.</h1>' .
            '<p>Utilisez ce code pour verifier votre compte :</p>' .
            '<div style="font-size:32px;font-weight:800;letter-spacing:6px;background:#eff8f0;padding:18px;border-radius:12px;text-align:center;color:#1b5e20;">' .
            htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') .
            '</div>' .
            '<p style="margin-top:18px;">Ce code expire dans 10 minutes.</p>'
        );

        return $this->send($email, $subject, $html);
    }

    public function sendDeletionNotification($email, $username) {
        $subject = 'Compte supprime - TuniVoyage';
        $html = $this->wrapHtml(
            '<h1>Compte supprime</h1>' .
            '<p>Bonjour ' . htmlspecialchars((string) $username, ENT_QUOTES, 'UTF-8') . '.</p>' .
            '<p>Votre compte TuniVoyage a ete supprime par un administrateur.</p>'
        );

        return $this->send($email, $subject, $html);
    }

    public function getLastError() {
        return $this->lastError;
    }

    private function send($to, $subject, $html) {
        $this->lastError = '';

        if (!$this->hasConfiguredTransport()) {
            $this->lastError = 'Email delivery is not configured.';
            error_log('MailerService error: missing MAILER_DSN configuration.');
            return false;
        }

        try {
            $transport = Transport::fromDsn($this->dsn);
            $mailer = new Mailer($transport);
            $message = (new Email())
                ->from(new Address($this->fromAddress, $this->fromName))
                ->to((string) $to)
                ->subject((string) $subject)
                ->html((string) $html);

            $mailer->send($message);
            return true;
        } catch(Throwable $exception) {
            $this->lastError = $exception->getMessage();
            error_log('MailerService error: ' . $exception->getMessage());
            return false;
        }
    }

    private function hasConfiguredTransport() {
        if ($this->dsn === '') {
            return false;
        }

        $normalizedDsn = strtolower($this->dsn);
        return $normalizedDsn !== 'null://null';
    }

    private function buildGmailDsn() {
        $gmailAddress = $this->gmailAddress;
        $gmailAppPassword = preg_replace('/\s+/', '', (string) $this->envValue('MAILER_GMAIL_APP_PASSWORD', ''));

        if ($gmailAddress === '' || $gmailAppPassword === '') {
            return '';
        }

        return sprintf(
            'smtps://%s:%s@smtp.gmail.com:465',
            rawurlencode($gmailAddress),
            rawurlencode($gmailAppPassword)
        );
    }

    private function wrapHtml($content) {
        return '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:Arial,sans-serif;background:#f5f7fb;padding:24px;">' .
            '<div style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:18px;padding:28px;border:1px solid #dce7dd;">' .
            $content .
            '<p style="margin-top:24px;color:#6b7d6c;font-size:12px;">TuniVoyage automated notification</p>' .
            '</div></body></html>';
    }

    private function envValue($key, $default = null) {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if($value === false || $value === null || $value === '') {
            return $default;
        }
        return $value;
    }
}
?>
>>>>>>> origin/HEDI_WEB1
