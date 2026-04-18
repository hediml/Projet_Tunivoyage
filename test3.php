<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyagee', 'root', '');
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
$stmt->execute(['projet.mobile2003@gmail.com']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    echo "NO USER FOUND IN DB!";
} else {
    echo "USER FOUND!\n";
    print_r($user);
}
