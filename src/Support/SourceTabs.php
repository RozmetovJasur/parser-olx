<?php

declare(strict_types=1);

namespace App\Support;

use App\Repository\ListingRepository;
use App\Source\SourceRegistry;

/**
 * Katalog manba tab'larini (olx/uybor/realt24) qurish — barcha sahifalar uchun umumiy.
 */
class SourceTabs
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly ListingRepository $repository,
    ) {
    }

    /**
     * @return array{tabs: array<int,array{key:string,label:string,count:int,active:bool}>, active: string}
     */
    public function build(?string $requestedActive): array
    {
        $counts = $this->repository->versionCountBySource();

        // Standart: registr tartibida ma'lumoti bor birinchi manba (odatda olx)
        $default = 'olx';
        foreach ($this->sources->all() as $s) {
            if (($counts[$s->key()] ?? 0) > 0) {
                $default = $s->key();
                break;
            }
        }
        $active = ($requestedActive !== null && $requestedActive !== '') ? $requestedActive : $default;

        $tabs = array_map(static fn ($s): array => [
            'key' => $s->key(),
            'label' => $s->label(),
            'count' => $counts[$s->key()] ?? 0,
            'active' => $s->key() === $active,
        ], $this->sources->all());

        return ['tabs' => $tabs, 'active' => $active];
    }
}
