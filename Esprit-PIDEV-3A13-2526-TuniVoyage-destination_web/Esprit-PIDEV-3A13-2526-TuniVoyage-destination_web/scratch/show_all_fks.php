<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');
$res = $pdo->query("SHOW TABLES");
while ($row = $res->fetch(PDO::FETCH_NUM)) {
    $table = $row[0];
    echo "--- Table: $table ---\n";
    $stmt = $pdo->query("SHOW CREATE TABLE `$table`");
    $row2 = $stmt->fetch(PDO::FETCH_ASSOC);
    echo $row2['Create Table'] . "\n\n";
}
