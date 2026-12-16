<?php

namespace App\Modules\Catalog\Http;

use App\Modules\Catalog\Models\OfferImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OfferImage */
class OfferImageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mime' => $this->mime,
            'width' => $this->width,
            'height' => $this->height,
            'sort_order' => $this->sort_order,
            'authorized_at' => $this->authorized_at?->toISOString(),
        ];
    }
}
