<?php

declare(strict_types=1);

namespace App\Parser;

use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Sotuvchi profil sahifasidan uning jami aktiv e'lonlari sonini oladi.
 *
 * Eslatma: selektorlar olx tuzilishiga bog'liq; o'zgarsa moslash kerak.
 */
class SellerParser
{
    public function __construct(private readonly OlxClient $client)
    {
    }

    /**
     * Sotuvchining jami aktiv e'lonlari soni. Topilmasa null.
     */
    public function fetchActiveCount(string $profileUrl): ?int
    {
        try {
            $html = $this->client->getHtml($profileUrl);
        } catch (RuntimeException) {
            return null;
        }

        $crawler = new Crawler($html);

        // 1) Aniq selektorlar
        foreach (['[data-testid="user-offers-count"]', '[data-cy="user-ads-count"]'] as $selector) {
            $node = $crawler->filter($selector);
            if ($node->count() > 0) {
                $count = $this->digits($node->first()->text(''));
                if ($count !== null) {
                    return $count;
                }
            }
        }

        // 2) Matn bo'yicha fallback: "... 12 ta e'lon ..." / "12 объявлений"
        if (preg_match('#(\d[\d\s]*)\s*(?:ta\s*)?(?:e[\'`]?lon|объявлени)#iu', $html, $m)) {
            return $this->digits($m[1]);
        }

        return null;
    }

    private function digits(string $text): ?int
    {
        $digits = preg_replace('#[^0-9]#', '', $text);
        return ($digits === '' || $digits === null) ? null : (int) $digits;
    }
}
