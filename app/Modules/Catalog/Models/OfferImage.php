<?php

namespace App\Modules\Catalog\Models;

use Carbon\CarbonImmutable;
use Database\Factories\OfferImageFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property CarbonImmutable|null $authorized_at */
#[UseFactory(OfferImageFactory::class)]
class OfferImage extends Model
{
    /** @use HasFactory<OfferImageFactory> */
    use HasFactory;

    protected $fillable = ['offer_id', 'object_key', 'checksum', 'mime', 'width', 'height', 'sort_order', 'origin'];

    protected $hidden = ['object_key', 'origin'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
            'authorized_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }
}
