<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');
$tables = ['commande', 'reclamation', 'reservation'];
foreach ($tables as $table) {
    echo "--- Table: $table ---\n";
    $query = "SELECT $table.user_id FROM $table LEFT JOIN users ON $table.user_id = users.id_user WHERE users.id_user IS NULL AND $table.user_id IS NOT NULL";
    $stmt = $pdo->query($query);
    $invalid = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (count($invalid) > 0) {
        echo "Found " . count($invalid) . " invalid user_id values: " . implode(', ', array_unique($invalid)) . "\n";
    } else {
        echo "No invalid user_id values found.\n";
    }
}
echo "\n";
