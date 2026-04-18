<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');
$query = "SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
          FROM information_schema.KEY_COLUMN_USAGE 
          WHERE REFERENCED_TABLE_NAME IS NOT NULL 
          AND CONSTRAINT_SCHEMA = 'tunivoyage'";
$stmt = $pdo->query($query);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['TABLE_NAME']}.{$row['COLUMN_NAME']} -> {$row['REFERENCED_TABLE_NAME']}.{$row['REFERENCED_COLUMN_NAME']} ({$row['CONSTRAINT_NAME']})\n";
}
