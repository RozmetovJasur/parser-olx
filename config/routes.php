<?php

declare(strict_types=1);

use App\Action\CatalogAction;
use App\Action\ListingShowAction;
use Slim\App;

return static function (App $app): void {
    $app->get('/', CatalogAction::class)->setName('catalog');
    $app->get('/listing/{id:[0-9]+}', ListingShowAction::class)->setName('listing.show');
    $app->get('/{source:olx|uybor|realt24}', CatalogAction::class)->setName('catalog.source');
};
