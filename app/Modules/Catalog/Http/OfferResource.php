<?php

namespace App\Modules\Catalog\Http;

use App\Modules\Catalog\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Offer */
class OfferResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'supplier_id' => $this->supplier_id,
            'category_id' => $this->category_id,
            'external_sku' => $this->external_sku,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'color' => $this->color,
            'material' => $this->material,
            'size_info' => $this->size_info,
            'unit_price_cents' => $this->unit_price_cents,
            'currency' => $this->currency,
            'min_order_qty' => $this->min_order_qty,
            'availability' => $this->availability,
            'status' => $this->status,
            'source_url' => $this->source_url,
            'observed_at' => $this->observed_at?->toISOString(),
            'last_confirmed_at' => $this->last_confirmed_at?->toISOString(),
            'expires_at' => $this->expires_at?->toISOString(),
            'publicly_visible' => $this->whenHas('publicly_visible'),
            'images' => OfferImageResource::collection($this->whenLoaded('images')),
        ];
    }
}
