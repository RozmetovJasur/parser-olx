<?php

declare(strict_types=1);

namespace App\Parser;

use App\Parser\Dto\ListingData;
use App\Parser\Dto\SellerData;
use Symfony\Component\DomCrawler\Crawler;

/**
 * olx.uz HTML'dan e'lon ma'lumotini ajratib oluvchi.
 *
 * Eslatma: olx styled-components ishlatadi va elementlar ichiga <style>
 * bloklarini joylaydi — shuning uchun matn olishdan oldin ular tozalanadi.
 * Sayt tuzilishi o'zgarsa selektorlarni moslash kerak bo'lishi mumkin.
 */
class ListingParser
{
    public function __construct(private readonly OlxClient $client)
    {
    }

    /**
     * Kategoriya (ro'yxat) sahifasidan e'lonlar qisqacha ma'lumotini oladi.
     *
     * @return ListingData[]
     */
    public function parseListPage(string $html): array
    {
        $crawler = $this->cleanCrawler($html);
        $items = [];

        foreach ($crawler->filter('div[data-cy="l-card"]') as $node) {
            $data = $this->parseCard(new Crawler($node));
            if ($data !== null) {
                $items[] = $data;
            }
        }

        return $items;
    }

    /**
     * Batafsil sahifani o'qib, mavjud DTO'ni to'ldiradi (tavsif, rasmlar, sotuvchi).
     */
    public function parseDetail(string $html, ListingData $listing): void
    {
        $crawler = $this->cleanCrawler($html);

        $listing->description = $this->firstText($crawler, [
            '[data-cy="ad_description"]',
            '[data-testid="ad_description"]',
        ]);

        $listing->images = $this->extractImages($html);
        if ($listing->images !== []) {
            $listing->mainImageUrl = $listing->images[0];
        }

        $sellerHref = $this->firstAttr($crawler, [
            '[data-testid="user-profile-link"]',
            'a[href*="/list/user/"]',
        ], 'href');
        if ($sellerHref !== null) {
            $listing->seller ??= new SellerData();
            $listing->seller->profileUrl = $this->client->absoluteUrl($sellerHref);
            $listing->seller->externalId = $this->userIdFromUrl($sellerHref);
        }

        $sellerName = $this->firstText($crawler, ['[data-testid="user-profile-user-name"]']);
        if ($sellerName !== null) {
            $listing->seller ??= new SellerData();
            $listing->seller->name = $sellerName;
        }
    }

    private function parseCard(Crawler $card): ?ListingData
    {
        $titleBox = $card->filter('[data-cy="ad-card-title"]');
        if ($titleBox->count() === 0) {
            return null;
        }

        $link = $titleBox->filter('a');
        $href = $link->count() > 0 ? $link->first()->attr('href') : null;
        if ($href === null || $href === '') {
            return null;
        }

        $data = new ListingData();
        $data->url = $this->client->absoluteUrl($href);
        $data->externalId = $this->idFromCard($card, $href);

        $title = $this->firstText($titleBox, ['h4', 'h6', 'a']) ?? '';
        $data->title = mb_substr($title, 0, 490);
        if ($data->title === '') {
            return null;
        }

        [$price, $currency] = $this->parsePrice(
            $this->firstText($card, ['p[data-testid="ad-price"]'])
        );
        $data->price = $price;
        $data->currency = $currency;

        $locationDate = $this->firstText($card, ['p[data-testid="location-date"]']);
        if ($locationDate !== null) {
            $parts = array_map('trim', explode(' - ', $locationDate));
            $data->location = $parts[0] ?? null;
            $data->postedAt = $parts[1] ?? null;
        }

        $img = $card->filter('img');
        if ($img->count() > 0) {
            $data->mainImageUrl = $img->first()->attr('src') ?: $img->first()->attr('data-src');
        }

        return $data;
    }

    /**
     * olx CDN galereya rasmlarini oladi (bazaga keltirib, katta o'lchamda, takrorsiz).
     *
     * @return string[]
     */
    private function extractImages(string $html): array
    {
        preg_match_all(
            '#https://[a-z0-9.\-]*olxcdn\.com(?::\d+)?/v1/files/[^"\'\\\\ ;]+#i',
            $html,
            $matches
        );
        $bases = array_values(array_unique($matches[0] ?? []));

        return array_map(static fn (string $b): string => $b . ';s=1000x700;q=80', $bases);
    }

    private function idFromCard(Crawler $card, string $href): string
    {
        $id = $card->attr('id');
        if ($id !== null && $id !== '') {
            return $id;
        }
        if (preg_match('#ID([A-Za-z0-9]+)\.html#', $href, $m)) {
            return $m[1];
        }
        return substr(sha1($href), 0, 16);
    }

    private function userIdFromUrl(string $href): ?string
    {
        if (preg_match('#/user/([A-Za-z0-9]+)#', $href, $m)) {
            return $m[1];
        }
        return null;
    }

    /** Narx matnidan birinchi son guruhini va valyutani ajratadi. */
    private function parsePrice(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [null, null];
        }

        $currency = null;
        if (str_contains($text, 'у.е') || str_contains($text, '$')) {
            $currency = '$';
        } elseif (stripos($text, 'сум') !== false || stripos($text, "so'm") !== false || stripos($text, 'sum') !== false) {
            $currency = "so'm";
        }

        $price = null;
        if (preg_match('#\d[\d\s]*#u', $text, $m)) {
            $digits = preg_replace('#\D#', '', $m[0]);
            $price = ($digits === '') ? null : (float) $digits;
        }

        return [$price, $currency];
    }

    /** <style> bloklarini olib tashlab, Crawler qaytaradi (styled-components ifloslanishidan saqlanish). */
    private function cleanCrawler(string $html): Crawler
    {
        $clean = preg_replace('#<style[^>]*>.*?</style>#s', '', $html) ?? $html;
        return new Crawler($clean);
    }

    /** Berilgan selektorlardan birinchi mavjudining matnini qaytaradi. */
    private function firstText(Crawler $crawler, array $selectors): ?string
    {
        foreach ($selectors as $selector) {
            $node = $crawler->filter($selector);
            if ($node->count() > 0) {
                $text = trim($node->first()->text(''));
                if ($text !== '') {
                    return $text;
                }
            }
        }
        return null;
    }

    /** Birinchi mos selektorning atributini qaytaradi. */
    private function firstAttr(Crawler $crawler, array $selectors, string $attr): ?string
    {
        foreach ($selectors as $selector) {
            $node = $crawler->filter($selector);
            if ($node->count() > 0) {
                $value = $node->first()->attr($attr);
                if ($value !== null && $value !== '') {
                    return $value;
                }
            }
        }
        return null;
    }
}
