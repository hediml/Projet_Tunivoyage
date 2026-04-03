<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class MailerService
{
    private MailerInterface $mailer;

    public function __construct(MailerInterface $mailer)
    {
        $this->mailer = $mailer;
    }

    public function sendVerificationEmail(string $email, string $username, string $code): void
    {
        $emailMessage = (new Email())
            ->from(new Address('hafsiramez@gmail.com', 'Tunivoyage'))
            ->to($email)
            ->subject('Vérification de compte - Tunivoyage')
            ->html($this->getVerificationEmailTemplate($username, $code));

        $this->mailer->send($emailMessage);
    }

    public function sendDeletionNotification(string $email, string $username): void
    {
        try {
            $emailMessage = (new Email())
                ->from(new Address('hafsiramez@gmail.com', 'Tunivoyage'))
                ->to($email)
                ->subject('Compte supprimé - Tunivoyage')
                ->html($this->getDeletionEmailTemplate($username));

            $this->mailer->send($emailMessage);
        } catch (\Exception $e) {
            error_log('Mailer error: ' . $e->getMessage());
        }
    }

    private function getVerificationEmailTemplate(string $username, string $code): string
    {
        return <<<HTML
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <style>
                    body { font-family: Arial, sans-serif; background-color: #f5f5f5; }
                    .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; padding: 40px; border-radius: 8px; }
                    .header { color: #2c3e50; margin-bottom: 30px; }
                    .code-box { background-color: #ecf0f1; padding: 20px; border-radius: 5px; text-align: center; margin: 30px 0; }
                    .code { font-size: 32px; font-weight: bold; color: #3498db; letter-spacing: 5px; }
                    .footer { color: #7f8c8d; font-size: 12px; margin-top: 30px; border-top: 1px solid #ecf0f1; padding-top: 20px; }
                </style>
            </head>
            <body>
                <div class="container">
                    <h1 class="header">Bienvenue sur Tunivoyage, $username!</h1>
                    <p>Pour vérifier votre compte, veuillez utiliser le code suivant:</p>
                    <div class="code-box">
                        <div class="code">$code</div>
                    </div>
                    <p>Ce code expire dans 10 minutes.</p>
                    <p>Merci d'avoir rejoint Tunivoyage!</p>
                    <div class="footer">
                        <p>Ne partagez ce code avec personne.</p>
                    </div>
                </div>
            </body>
            </html>
            HTML;
    }

    private function getDeletionEmailTemplate(string $username): string
    {
        return <<<HTML
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <style>
                    body { font-family: Arial, sans-serif; background-color: #f5f5f5; }
                    .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; padding: 40px; border-radius: 8px; }
                    .header { color: #2c3e50; margin-bottom: 30px; }
                    .footer { color: #7f8c8d; font-size: 12px; margin-top: 30px; border-top: 1px solid #ecf0f1; padding-top: 20px; }
                </style>
            </head>
            <body>
                <div class="container">
                    <h1 class="header">Compte supprimé</h1>
                    <p>Cher $username,</p>
                    <p>Votre compte sur Tunivoyage a été supprimé par un administrateur.</p>
                    <p>Si vous avez des questions, veuillez nous contacter.</p>
                    <div class="footer">
                        <p>Cordialement,<br>L'équipe Tunivoyage</p>
                    </div>
                </div>
            </body>
            </html>
            HTML;
    }
}
