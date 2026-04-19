<?php
echo "Testing DNS resolution...\n";
$hosts = ['google.com', 'generativelanguage.googleapis.com', 'github.com'];
foreach ($hosts as $host) {
    $ip = gethostbyname($host);
    if ($ip === $host) {
        echo "[FAIL] Could not resolve $host\n";
    } else {
        echo "[OK] $host resolved to $ip\n";
    }
}

echo "\nTesting HTTP request to Google...\n";
$ch = curl_init("https://www.google.com");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$res = curl_exec($ch);
if ($res === false) {
    echo "[FAIL] Curl error: " . curl_error($ch) . "\n";
} else {
    echo "[OK] Successfully reached Google\n";
}
curl_close($ch);
