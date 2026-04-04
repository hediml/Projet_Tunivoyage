<?php

$projectRoot = __DIR__;
$schemaPath = $projectRoot . '/schema.txt';
$tablesPath = $projectRoot . '/tables.txt';

$schema = is_file($schemaPath) ? trim((string) file_get_contents($schemaPath)) : 'Schema file not found.';
$tables = is_file($tablesPath) ? trim((string) file_get_contents($tablesPath)) : 'Tables file not found.';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TuniVoyage Reverse Engineering</title>
    <style>
        body {
            font-family: Consolas, monospace;
            margin: 2rem;
            background: #f5f7fb;
            color: #1f2937;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        }
        h1, h2 {
            margin-top: 0;
        }
        pre {
            white-space: pre-wrap;
            word-break: break-word;
            background: #0f172a;
            color: #e2e8f0;
            padding: 1rem;
            border-radius: 8px;
            overflow: auto;
        }
        ul {
            padding-left: 1.25rem;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>TuniVoyage Reverse Engineering</h1>
        <p>This project now runs as a Symfony 6.4-compatible application while preserving the existing MVC structure.</p>
    </div>

    <div class="card">
        <h2>MVC Mapping</h2>
        <ul>
            <li><strong>Models:</strong> <code>SCR/models/</code></li>
            <li><strong>Controllers:</strong> <code>SCR/controllers/</code></li>
            <li><strong>Views:</strong> <code>SCR/views/</code></li>
            <li><strong>Symfony public entrypoint:</strong> <code>public/index.php</code></li>
            <li><strong>Legacy bootstrap kept in use:</strong> <code>index.php</code></li>
        </ul>
    </div>

    <div class="card">
        <h2>Detected Tables</h2>
        <pre><?= htmlspecialchars($tables, ENT_QUOTES, 'UTF-8') ?></pre>
    </div>

    <div class="card">
        <h2>Detected Schema</h2>
        <pre><?= htmlspecialchars($schema, ENT_QUOTES, 'UTF-8') ?></pre>
    </div>
</body>
</html>
