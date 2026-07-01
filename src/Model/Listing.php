<?php

declare(strict_types=1);

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $run_id
 * @property string $external_id
 * @property string $title
 * @property float|null $price
 * @property string|null $currency
 * @property string $url
 * @property string|null $location
 * @property string|null $description
 * @property string|null $main_image_url
 * @property array $images
 * @property string|null $seller_name
 * @property int|null $seller_active_count
 */
class Listing extends Model
{
    protected $table = 'listings';

    protected $fillable = [
        'run_id',
        'source',
        'external_id',
        'title',
        'price',
        'currency',
        'url',
        'location',
        'posted_at',
        'description',
        'main_image_url',
        'images',
        'seller_external_id',
        'seller_name',
        'seller_profile_url',
        'seller_active_count',
        'parsed_at',
    ];

    protected $casts = [
        'images' => 'array',
        'price' => 'decimal:2',
        'seller_active_count' => 'integer',
        'parsed_at' => 'datetime',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(ParseRun::class, 'run_id');
    }

    /** Narxni formatlangan ko'rinishda qaytaradi. */
    public function formattedPrice(): string
    {
        if ($this->price === null) {
            return 'Kelishilgan';
        }
        return number_format((float) $this->price, 0, '.', ' ') . ' ' . ($this->currency ?? '');
    }
}
