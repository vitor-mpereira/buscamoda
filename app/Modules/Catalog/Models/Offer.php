<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Supplier\Models\Supplier;
use Carbon\CarbonImmutable;
use Database\Factories\OfferFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonImmutable|null $observed_at
 * @property CarbonImmutable|null $last_confirmed_at
 * @property CarbonImmutable|null $expires_at
 */
#[UseFactory(OfferFactory::class)]
class Offer extends Model
{
    /** @use HasFactory<OfferFactory> */
    use HasFactory;

    protected $fillable = [
        'supplier_id', 'category_id', 'external_sku', 'slug', 'title', 'description',
        'color', 'material', 'size_info', 'unit_price_cents', 'min_order_qty',
        'availability', 'source_url', 'observed_at',
    ];

    protected $attributes = ['currency' => 'BRL', 'status' => 'draft', 'availability' => 'unknown'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'unit_price_cents' => 'integer',
            'min_order_qty' => 'integer',
            'observed_at' => 'immutable_datetime',
            'last_confirmed_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<OfferImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(OfferImage::class)->orderBy('sort_order')->orderBy('id');
    }
}
