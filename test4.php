<?php
require 'vendor/autoload.php';

use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactory;

$factory = new PasswordHasherFactory([
    'common' => ['algorithm' => 'auto'],
]);
$hasher = $factory->getPasswordHasher('common');

$hash = '$2y$13$CFDscTt8OWsvyIus1Fxp1OsfjqwPp9583TvHstb13cHmw9xEbndE.';

// Let's test a few common passwords they might have used.
$passwords = ['123456', '12345678', 'password', 'projet', 'hedi', 'hedi990', 'Mot de passe'];
$found = false;
foreach ($passwords as $p) {
    if ($hasher->verify($hash, $p)) {
        echo "Password is: $p\n";
        $found = true;
        break;
    }
}
if (!$found) echo "Password not found among common choices. It might be valid, just unknown to us.\n";
