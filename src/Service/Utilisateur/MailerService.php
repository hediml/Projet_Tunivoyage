<?php

namespace App\Service\Utilisateur;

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
