<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');

$drops = [
    ['commande', 'FK_6EEAA67DA76ED395'],
];

foreach ($drops as $d) {
    echo "Dropping constraint {$d[1]} from {$d[0]}...\n";
    try {
        $pdo->exec("ALTER TABLE `{$d[0]}` DROP FOREIGN KEY `{$d[1]}`");
        echo "Done.\n";
    } catch (Exception $e) {
        echo "Error or already dropped: " . $e->getMessage() . "\n";
    }
}
?>
