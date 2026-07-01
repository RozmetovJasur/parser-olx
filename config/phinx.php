<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

$rootPath = dirname(__DIR__);
if (file_exists($rootPath . '/.env')) {
    Dotenv::createImmutable($rootPath)->safeLoad();
}

$env = static fn (string $k, mixed $d = null): mixed => $_ENV[$k] ?? getenv($k) ?: $d;

return [
    'paths' => [
        'migrations' => $rootPath . '/db/migrations',
        'seeds' => $rootPath . '/db/seeds',
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'default',
        'default' => [
            'adapter' => 'pgsql',
            'host' => $env('DB_HOST', 'db'),
            'name' => $env('DB_DATABASE', 'olx'),
            'user' => $env('DB_USERNAME', 'olx'),
            'pass' => $env('DB_PASSWORD', 'secret'),
            'port' => (int) $env('DB_PORT', 5432),
            'charset' => 'utf8',
        ],
    ],
    'version_order' => 'creation',
];
