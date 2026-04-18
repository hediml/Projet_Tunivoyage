<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');
$res = $pdo->query("SHOW CREATE TABLE commande");
$row = $res->fetch(PDO::FETCH_ASSOC);
echo $row['Create Table'] . "\n";
