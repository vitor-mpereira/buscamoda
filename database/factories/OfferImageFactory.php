<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<OfferImage> */
class OfferImageFactory extends Factory
{
    protected $model = OfferImage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $key = 'tests/catalog/'.Str::lower((string) Str::ulid()).'.png';

        return [
            'offer_id' => Offer::factory(),
            'object_key' => $key,
            'checksum' => hash('sha256', $key),
            'mime' => 'image/png',
            'width' => 1,
            'height' => 1,
            'origin' => 'test',
        ];
    }
}
