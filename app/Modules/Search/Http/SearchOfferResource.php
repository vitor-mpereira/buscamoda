<?php

namespace App\Modules\Search\Http;

use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Offer */
class SearchOfferResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'unit_price_cents' => $this->unit_price_cents,
            'currency' => $this->currency,
            'min_order_qty' => $this->min_order_qty,
            'availability' => $this->availability,
            'observed_at' => $this->observed_at?->toISOString(),
            'last_confirmed_at' => $this->last_confirmed_at?->toISOString(),
            'images' => $this->images->map(fn (OfferImage $image): array => [
                'url' => route('api.catalog.offer-image', ['offer' => $this->slug, 'image' => $image->id], absolute: false),
                'alt' => 'Foto de '.$this->title,
            ])->all(),
            'category' => ['slug' => $this->category->slug, 'name' => $this->category->name],
            'supplier' => [
                'slug' => $this->supplier->slug,
                'name' => $this->supplier->name,
                'city' => $this->supplier->city,
                'state' => $this->supplier->state,
                'neighborhood' => $this->supplier->neighborhood,
            ],
        ];
    }
}
