<?php
require 'vendor/autoload.php';

$kernel = new App\Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();
$em = $container->get('doctrine')->getManager();
$hasher = $container->get('security.user_password_hasher');

$user = $em->getRepository('App\Entity\Utilisateur\User')->findOneBy(['email' => 'projet.mobile2003@gmail.com']);
if ($user) {
    $user->setPassword($hasher->hashPassword($user, '123456'));
    $em->flush();
    echo "Password reset to 123456";
}
