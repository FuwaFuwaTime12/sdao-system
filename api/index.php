<?php

declare(strict_types=1);

// Ensure writable /tmp storage & view compilation directories exist on Vercel serverless
$tmpDirs = [
    '/tmp/views',
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/storage/app/private',
];

foreach ($tmpDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

$isVercel = (bool) (getenv('VERCEL') || isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']));
$dbHost = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? ($_SERVER['DB_HOST'] ?? ''));

// Zero-config SQLite preview fallback on Vercel when no external DB_HOST is configured
if ($isVercel && $dbHost === '') {
    $sourceSqlite = __DIR__ . '/../database/database.sqlite';
    $targetSqlite = '/tmp/database.sqlite';

    if (! file_exists($targetSqlite) && file_exists($sourceSqlite)) {
        @copy($sourceSqlite, $targetSqlite);
        @chmod($targetSqlite, 0666);
    }

    putenv('DB_CONNECTION=sqlite');
    $_ENV['DB_CONNECTION'] = 'sqlite';
    $_SERVER['DB_CONNECTION'] = 'sqlite';

    putenv('DB_DATABASE=' . $targetSqlite);
    $_ENV['DB_DATABASE'] = $targetSqlite;
    $_SERVER['DB_DATABASE'] = $targetSqlite;
}

require __DIR__ . '/../public/index.php';
