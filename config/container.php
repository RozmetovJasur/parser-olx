<?php

declare(strict_types=1);

use App\Console\ParseCommand;
use App\Parser\ListingParser;
use App\Parser\OlxClient;
use App\Parser\SellerParser;
use App\Repository\ListingRepository;
use App\Source\OlxSource;
use App\Source\Realt24Source;
use App\Source\SourceRegistry;
use App\Source\UyborSource;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Psr\Container\ContainerInterface;
use Slim\Views\Twig;

use function DI\autowire;
use function DI\factory;

/**
 * PHP-DI ta'riflari. CLI va web uchun umumiy.
 */
return [
    'settings' => require __DIR__ . '/settings.php',

    // Guzzle — retry middleware bilan
    GuzzleClient::class => factory(function (ContainerInterface $c): GuzzleClient {
        $settings = $c->get('settings')['parser'];

        $stack = HandlerStack::create();
        $stack->push(Middleware::retry(
            function (int $retries, $request, $response = null, $exception = null): bool {
                if ($retries >= 2) {
                    return false;
                }
                if ($exception !== null) {
                    return true;
                }
                return $response !== null && $response->getStatusCode() >= 500;
            },
            fn (int $retries): int => 1000 * $retries
        ));

        return new GuzzleClient([
            'handler' => $stack,
            'base_uri' => $settings['base_url'],
            'timeout' => 20,
            'headers' => [
                'User-Agent' => $settings['user_agent'],
                'Accept-Language' => 'uz,ru;q=0.9,en;q=0.8',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ],
        ]);
    }),

    OlxClient::class => autowire()
        ->constructorParameter('defaultDelay', factory(
            fn (ContainerInterface $c): float => (float) $c->get('settings')['parser']['default_delay']
        ))
        ->constructorParameter('baseUrl', factory(
            fn (ContainerInterface $c): string => (string) $c->get('settings')['parser']['base_url']
        )),

    ListingParser::class => autowire(),
    SellerParser::class => autowire(),
    ListingRepository::class => autowire(),

    // Manbalar (strategiya) + registr
    OlxSource::class => autowire(),
    UyborSource::class => autowire(),
    Realt24Source::class => autowire(),
    SourceRegistry::class => factory(fn (ContainerInterface $c): SourceRegistry => new SourceRegistry(
        $c->get(OlxSource::class),
        $c->get(UyborSource::class),
        $c->get(Realt24Source::class),
    )),

    ParseCommand::class => autowire()
        ->constructorParameter('defaultPages', factory(
            fn (ContainerInterface $c): int => (int) $c->get('settings')['parser']['default_pages']
        ))
        ->constructorParameter('defaultDelay', factory(
            fn (ContainerInterface $c): float => (float) $c->get('settings')['parser']['default_delay']
        )),

    // Twig (web)
    Twig::class => factory(function (ContainerInterface $c): Twig {
        $settings = $c->get('settings')['twig'];
        return Twig::create($settings['paths'], ['cache' => $settings['cache']]);
    }),
];
