<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use Slim\Factory\AppFactory;
use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;

/** @var ContainerInterface $container */
$container = require dirname(__DIR__) . '/config/bootstrap.php';

AppFactory::setContainer($container);
$app = AppFactory::create();

// Twig
$twig = $container->get(Twig::class);
$app->add(TwigMiddleware::create($app, $twig));

// Routing + xatolarni ko'rsatish
$app->addRoutingMiddleware();
$settings = $container->get('settings');
$app->addErrorMiddleware((bool) $settings['app']['debug'], true, true);

// Routelar
(require dirname(__DIR__) . '/config/routes.php')($app);

$app->run();
