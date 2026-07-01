<?php

declare(strict_types=1);

/**
 * Markazlashgan sozlamalar. .env qiymatlari shu yerda o'qiladi.
 */

$env = static function (string $key, mixed $default = null): mixed {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return match (strtolower((string) $value)) {
        'true' => true,
        'false' => false,
        'null' => null,
        default => $value,
    };
};

return [
    'app' => [
        'env' => $env('APP_ENV', 'local'),
        'debug' => (bool) $env('APP_DEBUG', true),
    ],
    'db' => [
        'driver' => $env('DB_CONNECTION', 'pgsql'),
        'host' => $env('DB_HOST', 'db'),
        'port' => (int) $env('DB_PORT', 5432),
        'database' => $env('DB_DATABASE', 'olx'),
        'username' => $env('DB_USERNAME', 'olx'),
        'password' => $env('DB_PASSWORD', 'secret'),
        'charset' => 'utf8',
        'prefix' => '',
        'schema' => 'public',
    ],
    'parser' => [
        'base_url' => $env('OLX_BASE_URL', 'https://www.olx.uz'),
        'default_pages' => (int) $env('PARSE_DEFAULT_PAGES', 1),
        'default_delay' => (float) $env('PARSE_DEFAULT_DELAY', 1.5),
        'user_agent' => $env('PARSE_USER_AGENT', 'Mozilla/5.0'),
    ],
    'twig' => [
        'paths' => [dirname(__DIR__) . '/templates'],
        'cache' => false,
    ],
];
