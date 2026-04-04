<?php
require_once dirname(dirname(__DIR__)) . "/vendor/autoload.php";

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class MailerService {
    private $fromAddress;
    private $fromName;
    private $dsn;

    public function __construct() {
        $this->fromAddress = $this->envValue('MAILER_FROM', 'no-reply@tunivoyage.local');
        $this->fromName = $this->envValue('MAILER_FROM_NAME', 'TuniVoyage');
        $this->dsn = $this->envValue('MAILER_DSN', 'null://null');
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

    private function send($to, $subject, $html) {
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
            error_log('MailerService error: ' . $exception->getMessage());
            return false;
        }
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
