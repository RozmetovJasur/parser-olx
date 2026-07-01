<?php

declare(strict_types=1);

namespace App\Source;

use App\Parser\Dto\ListingData;
use App\Parser\Dto\SellerData;
use GuzzleHttp\Client as GuzzleClient;

/**
 * uybor.uz manbasi — rasmiy bo'lmagan JSON API (api.uybor.uz) orqali.
 * Barcha ma'lumot ro'yxat javobida keladi, batafsil sahifa kerak emas.
 */
class UyborSource implements ListingSource
{
    private const API = 'https://api.uybor.uz/api/v1/listings';
    private const PAGE_SIZE = 20;

    /** @var array<int,int|null> userId => aktiv e'lonlar soni (run davomida kesh) */
    private array $sellerCountCache = [];

    public function __construct(private readonly GuzzleClient $http)
    {
    }

    public function key(): string
    {
        return 'uybor';
    }

    public function label(): string
    {
        return 'Uybor';
    }

    public function supports(string $url): bool
    {
        return str_contains($url, 'uybor.uz');
    }

    public function fetchPage(string $url, int $page, float $delay, ?int $maxItems = null): array
    {
        // Sayt URL'idagi filtrlar (operationType__eq, category__eq, ...) to'g'ridan-to'g'ri API'ga mos
        $query = [];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $query['limit'] = self::PAGE_SIZE;
        $query['page'] = $page;

        $results = $this->getJson(self::API . '?' . http_build_query($query), $delay)['results'] ?? [];
        if ($maxItems !== null) {
            $results = array_slice($results, 0, $maxItems);
        }

        $items = [];
        foreach ($results as $r) {
            $items[] = $this->map($r, $delay);
        }
        return $items;
    }

    private function map(array $r, float $delay): ListingData
    {
        $d = new ListingData();
        $d->source = $this->key();
        $d->externalId = (string) ($r['id'] ?? '');
        $d->title = $this->buildTitle($r);
        $d->price = isset($r['price']) ? (float) $r['price'] : null;
        $d->currency = match ($r['priceCurrency'] ?? '') {
            'usd' => '$',
            'uzs' => "so'm",
            default => $r['priceCurrency'] ?? null,
        };
        $d->url = 'https://uybor.uz/listings/' . $d->externalId;
        $d->location = $r['address'] ?? null;
        $d->postedAt = isset($r['createdAt']) ? substr((string) $r['createdAt'], 0, 10) : null;
        $d->description = $r['description'] ?? null;
        // '/media/n/' (thumbnail ~5KB) o'rniga '/media/o/' (original ~160KB) ishlatamiz
        $d->images = array_values(array_filter(array_map(
            static fn (array $m): ?string => isset($m['url'])
                ? str_replace('/api/v1/media/n/', '/api/v1/media/o/', (string) $m['url'])
                : null,
            $r['media'] ?? []
        )));
        $d->mainImageUrl = $d->images[0] ?? null;

        $userId = isset($r['userId']) ? (int) $r['userId'] : null;
        if ($userId !== null) {
            $d->seller = new SellerData();
            $d->seller->externalId = (string) $userId;
            $d->seller->profileUrl = 'https://uybor.uz/user/' . $userId;
            $d->seller->activeCount = $this->sellerActiveCount($userId, $delay);
        }

        return $d;
    }

    private function buildTitle(array $r): string
    {
        $parts = [];
        if (!empty($r['room'])) {
            $parts[] = $r['room'] . '-xonali';
        }
        if (!empty($r['square'])) {
            $parts[] = $r['square'] . ' m²';
        }
        if (!empty($r['floor']) && !empty($r['floorTotal'])) {
            $parts[] = $r['floor'] . '/' . $r['floorTotal'] . ' qavat';
        }
        if (!empty($r['address'])) {
            $parts[] = $r['address'];
        }
        return $parts === [] ? 'Uybor #' . ($r['id'] ?? '') : implode(' · ', $parts);
    }

    /** Sotuvchining aktiv e'lonlari soni (run davomida keshlanadi). */
    private function sellerActiveCount(int $userId, float $delay): ?int
    {
        if (array_key_exists($userId, $this->sellerCountCache)) {
            return $this->sellerCountCache[$userId];
        }
        // Eslatma: to'g'ri filtr 'user__eq' (userId__eq inkor qilinadi va global jamini qaytaradi)
        $url = self::API . '?' . http_build_query(['user__eq' => $userId, 'limit' => 1]);
        $total = $this->getJson($url, $delay)['total'] ?? null;
        $count = $total !== null ? (int) $total : null;

        return $this->sellerCountCache[$userId] = $count;
    }

    private function getJson(string $url, float $delay): array
    {
        try {
            $res = $this->http->get($url, ['headers' => ['Accept' => 'application/json']]);
            $data = json_decode((string) $res->getBody(), true);
        } catch (\Throwable) {
            $data = [];
        } finally {
            if ($delay > 0) {
                usleep((int) round($delay * 1_000_000));
            }
        }
        return is_array($data) ? $data : [];
    }
}
