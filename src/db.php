<?php

function db_env(string $name): string
{
    $value = getenv($name);
    return is_string($value) ? trim($value) : '';
}

function db_config(): array
{
    $url = db_env('DATABASE_URL_UNPOOLED');
    if ($url === '') {
        $url = db_env('DATABASE_URL');
    }
    if ($url !== '') {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            throw new PDOException('DATABASE_URL задан, но адрес базы из него не читается');
        }
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        $sslmode = isset($query['sslmode']) ? (string) $query['sslmode'] : 'require';
        if ($sslmode === 'verify-full' || $sslmode === 'verify-ca') {
            $sslmode = 'require';
        }
        return [
            'host' => $parts['host'],
            'port' => (string) ($parts['port'] ?? '5432'),
            'dbname' => ltrim((string) ($parts['path'] ?? '/svyatcy_db'), '/'),
            'user' => rawurldecode((string) ($parts['user'] ?? '')),
            'password' => rawurldecode((string) ($parts['pass'] ?? '')),
            'sslmode' => $sslmode,
        ];
    }

    $host = db_env('DB_HOST');
    if ($host === '') {
        $host = 'db';
    }
    $sslmode = db_env('DB_SSLMODE');
    if ($sslmode === '') {
        $local = in_array($host, ['db', 'localhost', '127.0.0.1'], true);
        $sslmode = $local ? 'disable' : 'require';
    }

    return [
        'host' => $host,
        'port' => db_env('DB_PORT') !== '' ? db_env('DB_PORT') : '5432',
        'dbname' => db_env('DB_NAME') !== '' ? db_env('DB_NAME') : 'svyatcy_db',
        'user' => db_env('DB_USER') !== '' ? db_env('DB_USER') : 'admin',
        'password' => db_env('DB_PASSWORD') !== '' ? db_env('DB_PASSWORD') : 'secretpassword',
        'sslmode' => $sslmode,
    ];
}

try {
    $db = db_config();
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        $db['host'],
        $db['port'],
        $db['dbname'],
        $db['sslmode']
    );
    $pdo = new PDO($dsn, $db['user'], $db['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    require_once __DIR__ . '/schema.php';
    ensure_lab_schema($pdo);
} catch (PDOException $e) {
    die('Ошибка подключения к базе данных: ' . $e->getMessage());
}
