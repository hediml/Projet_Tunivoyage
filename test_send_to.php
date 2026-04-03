<?php
/**
 * Test sending a verification-style email to any address
 * Usage: php test_send_to.php target@email.com
 */

require_once __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;

// Load the DSN from .env manually
$envFile = __DIR__ . '/.env';
$env = [];
foreach (file($envFile) as $line) {
    $line = trim($line);
    if ($line && $line[0] !== '#' && str_contains($line, '=')) {
        [$key, $val] = explode('=', $line, 2);
        $env[trim($key)] = trim($val, '"\'');
    }
}

$dsn = $env['MAILER_DSN'] ?? null;
if (!$dsn) die("No MAILER_DSN found in .env\n");

// Replace %40 with @ for display only
echo "DSN: " . str_replace('%40', '@', $dsn) . "\n\n";

$toAddress = $argv[1] ?? 'hafsiramez@gmail.com';
echo "Sending test verification email TO: $toAddress\n\n";

try {
    $transport = Transport::fromDsn($dsn);
    $mailer    = new Mailer($transport);

    $email = (new Email())
        ->from('hafsiramez@gmail.com')
        ->to($toAddress)
        ->subject('Vérification de compte - Tunivoyage [TEST]')
        ->html('
            <div style="font-family:Arial;max-width:600px;margin:0 auto;padding:40px;background:#fff;border-radius:8px">
                <h1 style="color:#2c3e50">Bienvenue sur Tunivoyage!</h1>
                <p>Code de vérification:</p>
                <div style="background:#ecf0f1;padding:20px;border-radius:5px;text-align:center;margin:30px 0">
                    <div style="font-size:32px;font-weight:bold;color:#3498db;letter-spacing:5px">123456</div>
                </div>
                <p>Ce code expire dans 10 minutes.</p>
            </div>
        ');

    $mailer->send($email);
    echo "SUCCESS! Email sent to $toAddress\n";
    echo "Check inbox AND spam folder.\n";

} catch (\Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
    echo "\nFull error:\n";
    echo $e->getTraceAsString() . "\n";
}
