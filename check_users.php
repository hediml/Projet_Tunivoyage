<?php

declare(strict_types=1);

function loadEnvFile(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        if ($key === '' || isset($_ENV[$key]) || getenv($key) !== false) {
            continue;
        }

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        $_ENV[$key] = $value;
        putenv($key . '=' . $value);
    }
}

function getDatabaseDsnFromEnv(): array
{
    loadEnvFile(__DIR__ . '/.env');
    loadEnvFile(__DIR__ . '/.env.local');

    $databaseUrl = $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL') ?: '';
    if ($databaseUrl === '') {
        throw new RuntimeException('DATABASE_URL is missing. Set it in .env or .env.local');
    }

    $parts = parse_url($databaseUrl);
    if ($parts === false) {
        throw new RuntimeException('Invalid DATABASE_URL format');
    }

    $scheme = $parts['scheme'] ?? 'mysql';
    if ($scheme !== 'mysql') {
        throw new RuntimeException('Only mysql DATABASE_URL is supported in check_users.php');
    }

    $host = $parts['host'] ?? '127.0.0.1';
    $port = $parts['port'] ?? 3306;
    $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : '';
    $user = $parts['user'] ?? 'root';
    $password = $parts['pass'] ?? '';

    if ($dbname === '') {
        throw new RuntimeException('Database name is missing in DATABASE_URL');
    }

    return [
        'dsn' => "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        'user' => $user,
        'password' => $password,
        'database' => $dbname,
    ];
}

try {
    $config = getDatabaseDsnFromEnv();
    $pdo = new PDO($config['dsn'], $config['user'], $config['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $output = [];
    $output[] = '=== DATABASE ===';
    $output[] = '  name: ' . $config['database'];
    $output[] = '';
    $output[] = '=== ALL TABLES ===';

    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tableName) {
        $count = $pdo->query("SELECT COUNT(*) FROM `{$tableName}`")->fetchColumn();
        $output[] = "  {$tableName} ({$count} rows)";
    }

    $output[] = '';
    $output[] = '=== USERS TABLE COLUMNS ===';
    foreach ($pdo->query('DESCRIBE `users`')->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $output[] = "  {$column['Field']} ({$column['Type']})";
    }

    $output[] = '';
    $output[] = '=== LATEST 5 USERS (sanitized) ===';
    $columns = array_column($pdo->query('DESCRIBE `users`')->fetchAll(PDO::FETCH_ASSOC), 'Field');
    $pkCol = in_array('id', $columns, true) ? 'id' : 'id_user';

    $stmt = $pdo->query("SELECT * FROM `users` ORDER BY {$pkCol} DESC LIMIT 5");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        foreach ($row as $key => $value) {
            if (in_array($key, ['mot_de_passe', 'password', 'photo_profil', 'face_vector', 'id_user_str'], true)) {
                $value = '[hidden]';
            }
            $output[] = "  {$key}: {$value}";
        }
        $output[] = '---';
    }

    file_put_contents(__DIR__ . '/db_check_result.txt', implode("\n", $output));
    echo "Done! Results saved to db_check_result.txt for database: {$config['database']}\n";
} catch (Throwable $e) {
    file_put_contents(__DIR__ . '/db_check_result.txt', 'Error: ' . $e->getMessage());
    echo 'Error: ' . $e->getMessage() . "\n";
    exit(1);
}
