<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Dotenv\Dotenv;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Pagination\Paginator;
use Psr\Container\ContainerInterface;

require dirname(__DIR__) . '/vendor/autoload.php';

// .env yuklash (mavjud bo'lsa)
$rootPath = dirname(__DIR__);
if (file_exists($rootPath . '/.env')) {
    Dotenv::createImmutable($rootPath)->safeLoad();
}

// PHP-DI konteyner
$builder = new ContainerBuilder();
$builder->addDefinitions(__DIR__ . '/container.php');
/** @var ContainerInterface $container */
$container = $builder->build();

// Eloquent (Capsule) global ulanishi — CLI va web uchun
$dbConfig = $container->get('settings')['db'];
$capsule = new Capsule();
$capsule->addConnection($dbConfig, 'default');
$capsule->setAsGlobal();
$capsule->bootEloquent();

// Slim/Eloquent paginator URL/sahifa hal qiluvchilari web kontekstida o'rnatiladi (index.php).
Paginator::currentPageResolver(static fn (): int => 1);

return $container;
