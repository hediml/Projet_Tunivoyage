<?php
require_once __DIR__ . '/config/database.php';
$db = (new Database())->getConnection();
$stmt = $db->query('SELECT id_user, username, PhotoProfil FROM users ORDER BY id_user DESC LIMIT 5');
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "User #{$row['id_user']} ({$row['username']}): PhotoProfil = [{$row['PhotoProfil']}]\n";
}
