<?php

declare(strict_types=1);

namespace App\Source;

use App\Parser\Dto\ListingData;

/**
 * Har bir manba (olx, uybor, realt24) uchun yagona interfeys.
 */
interface ListingSource
{
    /** Manba kaliti: 'olx' | 'uybor' | 'realt24'. */
    public function key(): string;

    /** Ko'rsatiladigan nom (tab uchun). */
    public function label(): string;

    /** Berilgan URL shu manbaga tegishlimi (host bo'yicha). */
    public function supports(string $url): bool;

    /**
     * Bitta sahifani oladi. Bo'sh massiv qaytsa, pagination to'xtaydi.
     *
     * @param int|null $maxItems Shu sahifadan ko'pi bilan nechta olish (limit uchun); null = cheksiz
     * @return ListingData[]
     */
    public function fetchPage(string $url, int $page, float $delay, ?int $maxItems = null): array;
}
