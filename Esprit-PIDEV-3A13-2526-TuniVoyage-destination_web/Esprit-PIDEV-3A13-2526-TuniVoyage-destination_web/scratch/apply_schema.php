<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Read the SQL file (handling UTF-16LE)
$sqlContent = file_get_contents('schema_update.sql');
$sqlContent = mb_convert_encoding($sqlContent, 'UTF-8', 'UTF-16LE');

// Remove the "[OK] Nothing to update." or similar lines if present
$lines = explode("\n", $sqlContent);
$commands = [];
foreach ($lines as $line) {
    $line = trim($line);
    if (empty($line) || str_starts_with($line, '[') || str_starts_with($line, '-')) {
        continue;
    }
    // Simple split by semicolon (not perfect for complex SQL but usually fine for schema dumps)
    $cmds = explode(';', $line);
    foreach ($cmds as $cmd) {
        if (!empty(trim($cmd))) {
            $commands[] = trim($cmd) . ';';
        }
    }
}

echo "Executing " . count($commands) . " commands...\n";

$pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
foreach ($commands as $cmd) {
    try {
        echo "Running: $cmd\n";
        $pdo->exec($cmd);
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

echo "\nFinished.\n";
