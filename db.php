<?php
declare(strict_types=1);

function database(): PDO
{
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    $url = getenv('DATABASE_URL');
    if ($url) {
        $p = parse_url($url);
        if (!isset($p['host'], $p['user'], $p['pass'], $p['path'])
            || !in_array($p['scheme'] ?? '', ['postgres', 'postgresql'], true)) {
            throw new RuntimeException('Invalid DATABASE_URL');
        }
        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=require;connect_timeout=5',
            $p['host'], $p['port'] ?? 5432, rawurldecode(substr($p['path'], 1)));
        return new PDO($dsn, rawurldecode($p['user']), rawurldecode($p['pass']), $options);
    }
    if (getenv('APP_ENV') !== 'local' || getenv('RAILWAY_ENVIRONMENT_ID') || getenv('DYNO')) {
        throw new RuntimeException('DATABASE_URL required');
    }
    $dir = __DIR__ . '/var';
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    $db = new PDO('sqlite:' . $dir . '/orders.sqlite', null, null, $options);
    $db->exec('PRAGMA busy_timeout = 5000');
    migrate($db);
    return $db;
}

function migrate(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS orders (
        token VARCHAR(32) PRIMARY KEY,
        created BIGINT NOT NULL,
        customer TEXT NOT NULL,
        phone TEXT NOT NULL,
        address TEXT NOT NULL,
        note TEXT NOT NULL,
        items TEXT NOT NULL,
        total INTEGER NOT NULL,
        stage INTEGER NOT NULL DEFAULT 0 CHECK (stage BETWEEN 0 AND 3)
    )');
    $db->exec('CREATE INDEX IF NOT EXISTS orders_created ON orders (created DESC)');
}
