<?php
require 'vendor/autoload.php';
$kernel = new App\Kernel('dev', true);
$kernel->boot();
$em = $kernel->getContainer()->get('doctrine')->getManager();
$user = $em->getRepository('App\Entity\User')->findOneBy(['email' => 'projet.mobile2003@gmail.com']);
var_dump($user ? [
    'username' => $user->getUsername(),
    'email' => $user->getEmail(),
    'isVerified' => $user->isVerified(),
    'password_hash' => $user->getPassword()
] : 'Not found');
