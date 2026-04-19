<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=tunivoyage', 'root', '');

function cleanFK($pdo, $table, $col, $refTable, $refCol) {
    echo "Cleaning $table.$col (references $refTable.$refCol)...\n";
    $query = "UPDATE `$table` SET `$col` = NULL 
              WHERE `$col` IS NOT NULL 
              AND `$col` NOT IN (SELECT `$refCol` FROM `$refTable`)";
    try {
        $count = $pdo->exec($query);
        echo "Fixed $count rows.\n";
    } catch (Exception $e) {
        if ($e->getCode() == '42S21' || $e->getCode() == '42S22') {
             // Handle cases where table or column doesn't exist yet
             echo "Skipped (table or column not found).\n";
        } else {
             echo "Error: " . $e->getMessage() . "\n";
        }
    }
}

// Commande -> Users
cleanFK($pdo, 'commande', 'user_id', 'users', 'id_user');

// Reclamation -> Users
cleanFK($pdo, 'reclamation', 'user_id', 'users', 'id_user');

// Reservation -> Users
cleanFK($pdo, 'reservation', 'user_id', 'users', 'id_user');

// Reservation -> Destination
cleanFK($pdo, 'reservation', 'destination_id', 'destination', 'id');

// LigneCommande -> Commande
cleanFK($pdo, 'ligne_commande', 'idCommande', 'commande', 'idCommande');

// LigneCommande -> Materiel
cleanFK($pdo, 'ligne_commande', 'idMateriel', 'materiel', 'idMateriel');

// Materiel -> Categorie
cleanFK($pdo, 'materiel', 'idCategorie', 'categorie', 'id_categorie');

echo "\nDone cleaning.\n";
