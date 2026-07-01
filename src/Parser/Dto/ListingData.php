<?php

declare(strict_types=1);

namespace App\Parser\Dto;

/**
 * Bitta e'lon haqidagi yig'ilgan ma'lumot (ro'yxat + batafsil birlashtirilgan).
 */
class ListingData
{
    public string $source = 'olx';
    public string $externalId = '';
    public string $title = '';
    public ?float $price = null;
    public ?string $currency = null;
    public string $url = '';
    public ?string $location = null;
    public ?string $postedAt = null;
    public ?string $description = null;
    public ?string $mainImageUrl = null;

    /** @var string[] */
    public array $images = [];

    public ?SellerData $seller = null;

    /** Eloquent uchun massivga aylantirish. */
    public function toArray(): array
    {
        return [
            'source' => $this->source,
            'external_id' => $this->externalId,
            'title' => $this->title,
            'price' => $this->price,
            'currency' => $this->currency,
            'url' => $this->url,
            'location' => $this->location,
            'posted_at' => $this->postedAt,
            'description' => $this->description,
            'main_image_url' => $this->mainImageUrl,
            'images' => $this->images,
            'seller_external_id' => $this->seller?->externalId,
            'seller_name' => $this->seller?->name,
            'seller_profile_url' => $this->seller?->profileUrl,
            'seller_active_count' => $this->seller?->activeCount,
        ];
    }
}
