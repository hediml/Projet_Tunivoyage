<?php

use Symfony\Component\Dotenv\Dotenv;

require_once dirname(__DIR__) . '/vendor/autoload.php';

if(class_exists(Dotenv::class) && is_file(dirname(__DIR__) . '/.env')) {
    (new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');
}

chdir(dirname(__DIR__));

require dirname(__DIR__) . '/index.php';
