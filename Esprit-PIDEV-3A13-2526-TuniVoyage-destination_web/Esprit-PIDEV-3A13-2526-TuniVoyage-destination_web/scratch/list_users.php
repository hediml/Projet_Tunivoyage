<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');
    $stmt = $pdo->query('SELECT email, role FROM users');
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['email'] . ': ' . $row['role'] . PHP_EOL;
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
}
