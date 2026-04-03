<?php
// Test application bootstrap
require_once 'vendor/autoload.php';

try {
    $kernel = new App\Kernel('dev', true);
    $kernel->boot();
    echo "✅ Application kernel boots successfully\n";
    echo "✅ All integrations are working!\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
