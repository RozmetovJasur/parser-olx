<?php

declare(strict_types=1);

namespace App\Parser;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use RuntimeException;

/**
 * olx.uz sahifalarini olib keluvchi yengil HTTP qatlam.
 * Anti-bot uchun so'rovlar orasida pauza qiladi.
 */
class OlxClient
{
    public function __construct(
        private readonly GuzzleClient $http,
        private readonly float $defaultDelay = 1.5,
        private readonly string $baseUrl = 'https://www.olx.uz',
    ) {
    }

    /**
     * Berilgan URL'dan HTML oladi. Har so'rovdan keyin pauza.
     *
     * @throws RuntimeException olib bo'lmasa
     */
    public function getHtml(string $url, ?float $delay = null): string
    {
        try {
            $response = $this->http->get($url);
            $html = (string) $response->getBody();
        } catch (GuzzleException $e) {
            throw new RuntimeException("Sahifa olinmadi: {$url} ({$e->getMessage()})", 0, $e);
        } finally {
            $this->sleep($delay ?? $this->defaultDelay);
        }

        if (trim($html) === '') {
            throw new RuntimeException("Bo'sh javob: {$url}");
        }

        return $html;
    }

    /**
     * Kategoriya URL'iga `page` query parametrini qo'shadi/almashtiradi.
     */
    public function buildPageUrl(string $categoryUrl, int $page): string
    {
        $parts = parse_url($categoryUrl);
        parse_str($parts['query'] ?? '', $query);
        $query['page'] = $page;

        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? parse_url($this->baseUrl, PHP_URL_HOST);
        $path = $parts['path'] ?? '/';

        return sprintf('%s://%s%s?%s', $scheme, $host, $path, http_build_query($query));
    }

    /**
     * Nisbiy havolani to'liq URL'ga aylantiradi.
     */
    public function absoluteUrl(string $href): string
    {
        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
            return $href;
        }
        return rtrim($this->baseUrl, '/') . '/' . ltrim($href, '/');
    }

    private function sleep(float $seconds): void
    {
        if ($seconds > 0) {
            usleep((int) round($seconds * 1_000_000));
        }
    }
}
