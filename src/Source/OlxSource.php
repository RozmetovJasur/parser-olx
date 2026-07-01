<?php

declare(strict_types=1);

namespace App\Source;

use App\Parser\ListingParser;
use App\Parser\OlxClient;
use App\Parser\SellerParser;

/**
 * olx.uz manbasi — SSR HTML'ni parse qiladi, har e'lon uchun batafsil + sotuvchi sahifasi.
 */
class OlxSource implements ListingSource
{
    public function __construct(
        private readonly OlxClient $client,
        private readonly ListingParser $listingParser,
        private readonly SellerParser $sellerParser,
    ) {
    }

    public function key(): string
    {
        return 'olx';
    }

    public function label(): string
    {
        return 'OLX';
    }

    public function supports(string $url): bool
    {
        return str_contains($url, 'olx.uz');
    }

    public function fetchPage(string $url, int $page, float $delay, ?int $maxItems = null): array
    {
        $pageUrl = $this->client->buildPageUrl($url, $page);
        $html = $this->client->getHtml($pageUrl, $delay);
        $items = $this->listingParser->parseListPage($html);

        if ($maxItems !== null) {
            $items = array_slice($items, 0, $maxItems);
        }

        foreach ($items as $item) {
            $item->source = $this->key();
            $detailHtml = $this->client->getHtml($item->url, $delay);
            $this->listingParser->parseDetail($detailHtml, $item);

            if ($item->seller?->profileUrl !== null) {
                $item->seller->activeCount = $this->sellerParser->fetchActiveCount($item->seller->profileUrl);
            }
        }

        return $items;
    }
}
