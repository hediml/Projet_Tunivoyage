<?php
/**
 * Script pour créer les tables de la base de données tunivoyage
 */

require_once __DIR__ . '/vendor/autoload.php';

// Charger les variables d'environnement
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, '\'"');
        
        if (!isset($_ENV[$key])) {
            $_ENV[$key] = $value;
        }
    }
}

// Parser la DATABASE_URL
$databaseUrl = $_ENV['DATABASE_URL'] ?? '';
$url = parse_url($databaseUrl);

$host = $url['host'] ?? 'localhost';
$port = $url['port'] ?? 3306;
$user = $url['user'] ?? 'root';
$password = $url['pass'] ?? '';
$database = trim($url['path'], '/');

echo "\n🔗 Connexion à la base de données...\n";
echo "   Host: $host:$port\n";
echo "   Database: $database\n\n";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$database",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✅ Connexion établie!\n\n";
    
    // Créer les tables
    $sql = <<<SQL
    -- Table Classe
    CREATE TABLE IF NOT EXISTS classe (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(255) NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    
    -- Table Etudiant
    CREATE TABLE IF NOT EXISTS etudiant (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(255) NOT NULL UNIQUE,
        moyenne DECIMAL(4,2),
        classe_id INT,
        FOREIGN KEY (classe_id) REFERENCES classe(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    SQL;
    
    $statements = array_filter(array_map('trim', explode(';', $sql)), fn($s) => !empty($s));
    
    foreach ($statements as $statement) {
        if (empty($statement)) continue;
        $pdo->exec($statement);
        echo "✓ Exécuté: " . substr($statement, 0, 50) . "...\n";
    }
    
    echo "\n✅ Les tables ont été créées avec succès!\n\n";
    
    // Afficher les tables
    $result = $pdo->query("SHOW TABLES");
    $tables = $result->fetchAll(PDO::FETCH_COLUMN);
    
    echo "📋 Tables créées:\n";
    foreach ($tables as $table) {
        echo "   - $table\n";
    }
    
    echo "\n✅ Reverse engineering est prêt!\n";
    echo "📝 Exécutez maintenant: php bin/console make:entity --regenerate\n\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
?>
