<?php
declare(strict_types=1);

/**
 * Load simple KEY=value settings from EstateAgency/.env when a setting has not
 * already been supplied by the process environment. No third-party package is
 * required. Keep the real .env file out of version control.
 */
function loadLocalEnvironment(): void
{
    $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }

    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key === '' || getenv($key) !== false) {
            continue;
        }

        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}

function databaseConnection(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    loadLocalEnvironment();
    $host = getenv('REALHOME_DB_HOST') ?: '127.0.0.1';
    $port = getenv('REALHOME_DB_PORT') ?: '3306';
    $database = getenv('REALHOME_DB_NAME') ?: 'realhome_db';
    $username = getenv('REALHOME_DB_USER') ?: 'root';
    $password = getenv('REALHOME_DB_PASSWORD');
    $password = $password === false ? '' : $password;

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);
    $connection = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}
