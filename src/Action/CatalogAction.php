<?php

declare(strict_types=1);

namespace App\Action;

use App\Repository\ListingRepository;
use App\Support\SourceTabs;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

/**
 * Katalog: manba tab'lari (olx/uybor/realt24) + versiya + filtr + qidiruv + pagination.
 */
class CatalogAction
{
    public function __construct(
        private readonly ListingRepository $repository,
        private readonly Twig $twig,
        private readonly SourceTabs $sourceTabs,
    ) {
    }

    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $params = $request->getQueryParams();

        // Faol manba: URL path'idan (/uybor), yoki so'rovdan; aks holda standart
        $nav = $this->sourceTabs->build($args['source'] ?? $params['source'] ?? null);
        $activeSource = $nav['active'];

        $versions = $this->repository->versions($activeSource);

        $run = isset($params['version']) && $params['version'] !== ''
            ? $this->repository->findRunByVersion((int) $params['version'])
            : $this->repository->latestVersion($activeSource);

        // Tab bilan mos kelmasa — manba bo'yicha eng oxirgisi
        if ($run !== null && $run->source !== $activeSource) {
            $run = $this->repository->latestVersion($activeSource);
        }

        if ($run === null) {
            return $this->twig->render($response, 'list.twig', [
                'tabs' => $nav['tabs'],
                'activeSource' => $activeSource,
                'versions' => $versions,
                'run' => null,
                'listings' => [],
                'paginator' => null,
                'locations' => [],
                'filters' => $params,
            ]);
        }

        $filters = [
            'q' => $params['q'] ?? '',
            'price_min' => $params['price_min'] ?? '',
            'price_max' => $params['price_max'] ?? '',
            'location' => $params['location'] ?? '',
            'seller_min' => $params['seller_min'] ?? '',
            'seller_max' => $params['seller_max'] ?? '',
            'sort' => $params['sort'] ?? 'newest',
        ];
        $page = max(1, (int) ($params['page'] ?? 1));

        $paginator = $this->repository->paginateForRun($run->id, $filters, $page);

        return $this->twig->render($response, 'list.twig', [
            'tabs' => $nav['tabs'],
            'activeSource' => $activeSource,
            'versions' => $versions,
            'run' => $run,
            'listings' => $paginator->items(),
            'paginator' => $paginator,
            'locations' => $this->repository->locationsForRun($run->id),
            'filters' => $filters + ['version' => $run->version, 'source' => $activeSource],
        ]);
    }
}
