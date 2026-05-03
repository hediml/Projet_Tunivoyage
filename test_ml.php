<?php
require 'vendor/autoload.php';

use Symfony\Component\HttpClient\CurlHttpClient;
use App\Service\Forum\MlContentModerationService;

$c = new CurlHttpClient();
$s = new MlContentModerationService($c);
print_r($s->moderate('c0nnard'));
