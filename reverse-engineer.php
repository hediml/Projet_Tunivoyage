<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use Doctrine\DBAL\DriverManager;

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

function getDbParamsFromEnv(): array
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
        throw new RuntimeException('Only mysql DATABASE_URL is supported by this script');
    }

    $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : '';
    if ($dbname === '') {
        throw new RuntimeException('Database name is missing in DATABASE_URL');
    }

    return [
        'driver' => 'pdo_mysql',
        'host' => $parts['host'] ?? '127.0.0.1',
        'port' => $parts['port'] ?? 3306,
        'user' => $parts['user'] ?? 'root',
        'password' => $parts['pass'] ?? '',
        'dbname' => $dbname,
        'charset' => 'utf8mb4',
    ];
}

function tableNameToClassName(string $tableName): string
{
    $parts = explode('_', $tableName);
    $className = '';
    foreach ($parts as $part) {
        $className .= ucfirst($part);
    }
    return $className;
}

function columnNameToPropertyName(string $columnName): string
{
    $parts = explode('_', $columnName);
    $propertyName = array_shift($parts) ?? $columnName;
    foreach ($parts as $part) {
        $propertyName .= ucfirst($part);
    }
    return $propertyName;
}

function getTypeName(object $typeObject): string
{
    $class = get_class($typeObject);
    $shortName = explode('\\', $class);
    $shortName = end($shortName);
    return strtolower(str_replace('Type', '', (string) $shortName));
}

echo PHP_EOL;
echo "=================================================" . PHP_EOL;
echo "  REVERSE ENGINEERING" . PHP_EOL;
echo "=================================================" . PHP_EOL . PHP_EOL;

try {
    $dbParams = getDbParamsFromEnv();
    $conn = DriverManager::getConnection($dbParams);
    $conn->executeQuery('SELECT 1')->fetchOne();

    echo "Connected to database '{$dbParams['dbname']}'" . PHP_EOL . PHP_EOL;

    $schemaManager = $conn->createSchemaManager();
    $tables = $schemaManager->listTables();
    if ($tables === []) {
        throw new RuntimeException("No table found in database '{$dbParams['dbname']}'");
    }

    echo 'Tables found (' . count($tables) . '):' . PHP_EOL;
    foreach ($tables as $table) {
        echo '  - ' . $table->getName() . PHP_EOL;
    }
    echo PHP_EOL;

    $entityPath = __DIR__ . '/src/Entity';
    if (!is_dir($entityPath) && !mkdir($entityPath, 0777, true) && !is_dir($entityPath)) {
        throw new RuntimeException("Cannot create directory: {$entityPath}");
    }

    $typeMapping = [
        'string' => 'string',
        'integer' => 'int',
        'bigint' => 'int',
        'smallint' => 'int',
        'decimal' => 'string',
        'float' => 'float',
        'boolean' => 'bool',
        'datetime' => '\\DateTime',
        'datetimetz' => '\\DateTime',
        'datetime_immutable' => '\\DateTimeImmutable',
        'date' => '\\DateTime',
        'time' => '\\DateTime',
        'text' => 'string',
        'blob' => 'string',
        'json' => 'array',
    ];

    $generatedCount = 0;

    foreach ($tables as $table) {
        $tableName = $table->getName();
        $className = tableNameToClassName($tableName);
        $filePath = $entityPath . '/' . $className . '.php';
        $columns = $table->getColumns();

        $classContent = "<?php\n\n";
        $classContent .= "namespace App\\Entity;\n\n";
        $classContent .= "use Doctrine\\ORM\\Mapping as ORM;\n\n";
        $classContent .= "#[ORM\\Entity]\n";
        $classContent .= "#[ORM\\Table(name: '" . $tableName . "')]\n";
        $classContent .= "class " . $className . "\n";
        $classContent .= "{\n";

        foreach ($columns as $column) {
            $columnName = $column->getName();
            $columnType = getTypeName($column->getType());
            $phpType = $typeMapping[$columnType] ?? 'string';
            $isNullable = !$column->getNotnull();
            $nullable = $isNullable ? 'true' : 'false';
            $isPrimary = $table->getPrimaryKey() !== null && in_array($columnName, $table->getPrimaryKey()->getColumns(), true);

            if ($isPrimary) {
                $classContent .= "    #[ORM\\Id]\n";
                if ($column->getAutoincrement()) {
                    $classContent .= "    #[ORM\\GeneratedValue]\n";
                }
            }

            $classContent .= "    #[ORM\\Column(type: '" . $columnType . "', nullable: " . $nullable;
            if ($column->getLength() !== null) {
                $classContent .= ", length: " . $column->getLength();
            }
            $classContent .= ")]\n";

            $nullablePrefix = $isNullable ? '?' : '';
            $defaultValue = $isNullable ? ' = null' : '';
            $classContent .= "    private " . $nullablePrefix . $phpType . ' $' . $columnName . $defaultValue . ";\n\n";
        }

        foreach ($columns as $column) {
            $columnName = $column->getName();
            $propertyName = columnNameToPropertyName($columnName);
            $columnType = getTypeName($column->getType());
            $phpType = $typeMapping[$columnType] ?? 'string';
            $nullable = $column->getNotnull() ? '' : '?';

            $classContent .= '    public function get' . ucfirst($propertyName) . '(): ' . $nullable . $phpType . "\n";
            $classContent .= "    {\n";
            $classContent .= '        return $this->' . $columnName . ";\n";
            $classContent .= "    }\n\n";

            $classContent .= '    public function set' . ucfirst($propertyName) . '(' . $nullable . $phpType . ' $' . $columnName . "): self\n";
            $classContent .= "    {\n";
            $classContent .= '        $this->' . $columnName . ' = $' . $columnName . ";\n";
            $classContent .= "        return \$this;\n";
            $classContent .= "    }\n\n";
        }

        $classContent .= "}\n";

        file_put_contents($filePath, $classContent);
        $generatedCount++;
    }

    echo "Generated {$generatedCount} entities in src/Entity/" . PHP_EOL . PHP_EOL;
    echo "Suggested next commands:" . PHP_EOL;
    echo "  1. php bin/console doctrine:schema:validate" . PHP_EOL;
    echo "  2. php bin/console make:entity --overwrite" . PHP_EOL . PHP_EOL;
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
