<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');
$tables = ['commande', 'reclamation', 'reservation'];
foreach ($tables as $table) {
    echo "--- Foreign Keys for $table ---\n";
    $stmt = $pdo->query("SHOW CREATE TABLE `$table`");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo $row['Create Table'] . "\n\n";
}
