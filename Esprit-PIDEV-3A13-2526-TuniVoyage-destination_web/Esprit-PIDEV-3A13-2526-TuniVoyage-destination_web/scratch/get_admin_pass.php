<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');
$stmt = $pdo->prepare('SELECT email, password FROM users WHERE email = ?');
$stmt->execute(['hedi1.tunivoyage.com@gmail.com']);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Email: " . $row['email'] . PHP_EOL;
echo "Password: " . $row['password'] . PHP_EOL;
