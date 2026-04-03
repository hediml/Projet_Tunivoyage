<?php
// Test 1: Port 465 (SSL)
$context = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
$fp = @stream_socket_client('ssl://smtp.gmail.com:465', $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
if ($fp) {
    echo "Port 465 (SSL): CONNECTION SUCCESSFUL\n";
    fclose($fp);
} else {
    echo "Port 465 (SSL): FAILED - $errstr ($errno)\n";
}

// Test 2: Port 587 (TLS/STARTTLS)
$fp2 = @fsockopen('smtp.gmail.com', 587, $errno2, $errstr2, 10);
if ($fp2) {
    echo "Port 587 (TLS): CONNECTION SUCCESSFUL\n";
    fclose($fp2);
} else {
    echo "Port 587 (TLS): FAILED - $errstr2 ($errno2)\n";
}
