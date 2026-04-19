<?php
$tables = ['categorie', 'materiel', 'commande', 'ligne_commande', 'destination', 'reservation', 'users'];
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');
foreach ($tables as $table) {
    echo "--- Table: $table ---\n";
    try {
        $stmt = $pdo->query("DESCRIBE `$table`");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "{$row['Field']} ({$row['Type']})\n";
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
    echo "\n";
}
