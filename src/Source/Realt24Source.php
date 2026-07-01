<?php

declare(strict_types=1);

namespace App\Source;

use App\Parser\Dto\ListingData;
use App\Parser\Dto\SellerData;
use GuzzleHttp\Client as GuzzleClient;

/**
 * realt24.uz manbasi — SSR sahifaning __NEXT_DATA__ (React Query) JSON'idan o'qiydi.
 * Barcha ma'lumot sahifada keladi, batafsil sahifa kerak emas.
 */
class Realt24Source implements ListingSource
{
    public function __construct(private readonly GuzzleClient $http)
    {
    }

    public function key(): string
    {
        return 'realt24';
    }

    public function label(): string
    {
        return 'Realt24';
    }

    public function supports(string $url): bool
    {
        return str_contains($url, 'realt24.uz');
    }

    public function fetchPage(string $url, int $page, float $delay, ?int $maxItems = null): array
    {
        $html = $this->getHtml($this->withPage($url, $page), $delay);
        $next = $this->extractNextData($html);
        $listings = $this->findListings($next);

        if ($maxItems !== null) {
            $listings = array_slice($listings, 0, $maxItems);
        }

        $items = [];
        foreach ($listings as $row) {
            $items[] = $this->map($row);
        }
        return $items;
    }

    private function map(array $row): ListingData
    {
        $a = $row['attributes'] ?? [];
        $d = new ListingData();
        $d->source = $this->key();
        $d->externalId = (string) ($row['id'] ?? '');
        $d->title = $a['name']['ru'] ?? ($a['secondaryName']['ru'] ?? 'Realt24 #' . $d->externalId);

        $usd = $a['price']['usd'] ?? null;
        if ($usd !== null) {
            $d->price = (float) $usd;
            $d->currency = '$';
        } elseif (isset($a['price']['uzs'])) {
            $d->price = (float) $a['price']['uzs'];
            $d->currency = "so'm";
        }

        $d->url = 'https://realt24.uz/ru/' . $d->externalId;
        $d->description = $a['description']['ru'] ?? null;
        $d->postedAt = isset($a['publishedAt']) ? substr((string) $a['publishedAt'], 0, 10) : null;
        $d->location = $this->addressName($row) ?? 'Toshkent shahri';

        $d->images = array_values(array_filter(array_map(
            static fn (array $img): ?string => $img['original'] ?? ($img['w900'] ?? null),
            $a['imageSets'] ?? []
        )));
        $d->mainImageUrl = $d->images[0] ?? null;

        $userId = $row['relations']['user']['data']['id'] ?? null;
        if ($userId !== null) {
            $d->seller = new SellerData();
            $d->seller->externalId = (string) $userId;
        }

        return $d;
    }

    private function addressName(array $row): ?string
    {
        $addr = $row['relations']['address']['data']['attributes']['name'] ?? null;
        if (is_array($addr)) {
            return $addr['ru'] ?? ($addr['uz'] ?? null);
        }
        return is_string($addr) ? $addr : null;
    }

    /** dehydratedState ichidan e'lonlar massivini topadi (meta.totalCount + narxli elementlar). */
    private function findListings(array $next): array
    {
        $queries = $next['props']['pageProps']['dehydratedState']['queries'] ?? [];
        foreach ($queries as $q) {
            $meta = $q['state']['data']['meta'] ?? null;
            $data = $q['state']['data']['data'] ?? null;
            if (is_array($meta) && isset($meta['totalCount'])
                && is_array($data) && isset($data[0]['attributes']['price'])) {
                return $data;
            }
        }
        return [];
    }

    private function extractNextData(string $html): array
    {
        if (preg_match('#<script id="__NEXT_DATA__"[^>]*>(.*?)</script>#s', $html, $m)) {
            $data = json_decode($m[1], true);
            return is_array($data) ? $data : [];
        }
        return [];
    }

    private function withPage(string $url, int $page): string
    {
        if (preg_match('/[?&]page=\d+/', $url)) {
            return preg_replace('/([?&]page=)\d+/', '${1}' . $page, $url);
        }
        return $url . (str_contains($url, '?') ? '&' : '?') . 'page=' . $page;
    }

    private function getHtml(string $url, float $delay): string
    {
        try {
            $res = $this->http->get($url, ['headers' => ['Accept' => 'text/html']]);
            $html = (string) $res->getBody();
        } catch (\Throwable) {
            $html = '';
        } finally {
            if ($delay > 0) {
                usleep((int) round($delay * 1_000_000));
            }
        }
        return $html;
    }
}
