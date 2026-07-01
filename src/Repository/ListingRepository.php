<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Listing;
use App\Model\ParseRun;
use App\Parser\Dto\ListingData;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * E'lonlarni saqlash va katalog uchun o'qish query'lari.
 */
class ListingRepository
{
    /**
     * Bitta e'lonni run ichida saqlaydi (run_id + external_id bo'yicha unikal).
     */
    public function saveListing(int $runId, ListingData $data): Listing
    {
        $attributes = $data->toArray();
        $attributes['parsed_at'] = date('Y-m-d H:i:sP');

        return Listing::updateOrCreate(
            ['run_id' => $runId, 'external_id' => $data->externalId],
            $attributes + ['run_id' => $runId]
        );
    }

    /** Katalog dropdowni uchun yakunlangan versiyalar (yangi -> eski), manba bo'yicha. */
    public function versions(?string $source = null): Collection
    {
        return ParseRun::query()
            ->where('status', ParseRun::STATUS_COMPLETED)
            ->when($source !== null, fn ($q) => $q->where('source', $source))
            ->orderByDesc('version')
            ->get();
    }

    public function latestVersion(?string $source = null): ?ParseRun
    {
        return ParseRun::query()
            ->where('status', ParseRun::STATUS_COMPLETED)
            ->when($source !== null, fn ($q) => $q->where('source', $source))
            ->orderByDesc('version')
            ->first();
    }

    /** Har bir manba uchun yakunlangan versiyalar soni (tab'lar uchun). */
    public function versionCountBySource(): array
    {
        return ParseRun::query()
            ->where('status', ParseRun::STATUS_COMPLETED)
            ->selectRaw('source, count(*) as cnt')
            ->groupBy('source')
            ->pluck('cnt', 'source')
            ->all();
    }

    public function findRunByVersion(int $version): ?ParseRun
    {
        return ParseRun::query()->where('version', $version)->first();
    }

    /**
     * Tanlangan versiya bo'yicha filtrlangan, tartiblangan va sahifalangan e'lonlar.
     *
     * @param array{q?:string,price_min?:string,price_max?:string,location?:string,sort?:string} $filters
     */
    public function paginateForRun(int $runId, array $filters, int $page, int $perPage = 24): LengthAwarePaginator
    {
        $query = Listing::query()->where('run_id', $runId);

        if (!empty($filters['q'])) {
            $query->where('title', 'ILIKE', '%' . $filters['q'] . '%');
        }
        if (isset($filters['price_min']) && $filters['price_min'] !== '') {
            $query->where('price', '>=', (float) $filters['price_min']);
        }
        if (isset($filters['price_max']) && $filters['price_max'] !== '') {
            $query->where('price', '<=', (float) $filters['price_max']);
        }
        if (!empty($filters['location'])) {
            $query->where('location', 'ILIKE', '%' . $filters['location'] . '%');
        }
        if (isset($filters['seller_min']) && $filters['seller_min'] !== '') {
            $query->where('seller_active_count', '>=', (int) $filters['seller_min']);
        }
        if (isset($filters['seller_max']) && $filters['seller_max'] !== '') {
            $query->where('seller_active_count', '<=', (int) $filters['seller_max']);
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderByRaw('price ASC NULLS LAST'),
            'price_desc' => $query->orderByRaw('price DESC NULLS LAST'),
            'oldest' => $query->orderBy('id'),
            default => $query->orderByDesc('id'),
        };

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /** Tanlangan versiyadagi mavjud shaharlar (filtr select uchun). */
    public function locationsForRun(int $runId): array
    {
        return Listing::query()
            ->where('run_id', $runId)
            ->whereNotNull('location')
            ->distinct()
            ->orderBy('location')
            ->pluck('location')
            ->all();
    }

    public function find(int $id): ?Listing
    {
        return Listing::query()->with('run')->find($id);
    }
}
