<?php

declare(strict_types=1);

namespace App\Action;

use App\Repository\ListingRepository;
use App\Support\SourceTabs;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Views\Twig;

/**
 * Bitta e'lonning batafsil sahifasi: galereya, tavsif, sotuvchi, versiya.
 */
class ListingShowAction
{
    public function __construct(
        private readonly ListingRepository $repository,
        private readonly Twig $twig,
        private readonly SourceTabs $sourceTabs,
    ) {
    }

    public function __invoke(Request $request, Response $response, array $args): Response
    {
        $listing = $this->repository->find((int) $args['id']);
        if ($listing === null) {
            throw new HttpNotFoundException($request, 'E\'lon topilmadi');
        }

        $nav = $this->sourceTabs->build($listing->source);

        return $this->twig->render($response, 'show.twig', [
            'tabs' => $nav['tabs'],
            'activeSource' => $listing->source,
            'listing' => $listing,
            'run' => $listing->run,
        ]);
    }
}
