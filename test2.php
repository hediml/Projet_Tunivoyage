<?php
require 'vendor/autoload.php';
$kernel = new App\Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();
$em = $container->get('doctrine')->getManager();
$hasher = $container->get('security.user_password_hasher');

$user = $em->getRepository('App\Entity\Utilisateur\User')->findOneBy(['email' => 'projet.mobile2003@gmail.com']);
if (!$user) {
    echo "User not found\n";
    exit;
}

$isValid = $hasher->isPasswordValid($user, '123456'); // assuming they used a simple password like 123456? I cannot know.
var_dump([
    'email' => $user->getEmail(),
    'hashedPassword' => $user->getPassword(),
    'isVerified' => $user->isVerified()
]);
