<?php

declare(strict_types=1);

namespace App\Source;

use RuntimeException;

/**
 * Barcha manbalar ro'yxati va URL bo'yicha mosini topish.
 */
class SourceRegistry
{
    /** @var ListingSource[] */
    private array $sources;

    public function __construct(ListingSource ...$sources)
    {
        $this->sources = $sources;
    }

    /** @return ListingSource[] */
    public function all(): array
    {
        return $this->sources;
    }

    public function get(string $key): ?ListingSource
    {
        foreach ($this->sources as $s) {
            if ($s->key() === $key) {
                return $s;
            }
        }
        return null;
    }

    /** URL bo'yicha mos manbani topadi. */
    public function resolve(string $url): ListingSource
    {
        foreach ($this->sources as $s) {
            if ($s->supports($url)) {
                return $s;
            }
        }
        throw new RuntimeException("Bu URL uchun mos manba topilmadi: {$url}");
    }
}
