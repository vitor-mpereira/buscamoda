<?php

namespace App\Modules\Search\Infrastructure;

use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Models\Offer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class EligibleSearchOffers
{
    public function __construct(private OfferPublication $publication) {}

    /** @return Builder<Offer> */
    public function query(): Builder
    {
        $at = now();

        return $this->publication->eligible($at)->with([
            'supplier:id,slug,name,city,state,neighborhood',
            'category:id,slug,name',
            'images' => fn (HasMany $images) => $images->where('authorized_at', '<=', $at)->limit(1),
        ]);
    }

    /**
     * @param  Builder<Offer>  $query
     * @param  array<string, mixed>  $criteria
     */
    public function applyFilters(Builder $query, array $criteria): void
    {
        if (isset($criteria['category'])) {
            $query->whereHas('category', fn (Builder $category) => $category->whereIn('slug', $criteria['category']));
        }
        if (isset($criteria['state']) || isset($criteria['city']) || isset($criteria['neighborhood'])) {
            $query->whereHas('supplier', function (Builder $supplier) use ($criteria): void {
                if (isset($criteria['state'])) {
                    $supplier->whereIn('state', $criteria['state']);
                }
                foreach (['city', 'neighborhood'] as $field) {
                    if (isset($criteria[$field])) {
                        $values = $criteria[$field];
                        $parameters = implode(', ', array_fill(0, count($values), 'catalog_search_normalize(?)'));
                        $supplier->whereRaw("catalog_search_normalize({$field}) IN ({$parameters})", $values);
                    }
                }
            });
        }
        if (isset($criteria['price_min_cents'])) {
            $query->where('unit_price_cents', '>=', (int) $criteria['price_min_cents']);
        }
        if (isset($criteria['price_max_cents'])) {
            $query->where('unit_price_cents', '<=', (int) $criteria['price_max_cents']);
        }
        if (isset($criteria['max_min_order_qty'])) {
            $query->where('min_order_qty', '<=', (int) $criteria['max_min_order_qty']);
        }
        if (isset($criteria['availability'])) {
            $query->where('availability', $criteria['availability']);
        }
    }
}
