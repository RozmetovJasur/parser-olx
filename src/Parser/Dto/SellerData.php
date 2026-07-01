<?php

declare(strict_types=1);

namespace App\Parser\Dto;

/**
 * Sotuvchi haqidagi ma'lumot (snapshot).
 */
class SellerData
{
    public ?string $externalId = null;
    public ?string $name = null;
    public ?string $profileUrl = null;
    public ?int $activeCount = null;
}
