<?php

namespace App\Modules\Search\Actions;

use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchOffersByText
{
    private const TERMS = "plainto_tsquery('pg_catalog.portuguese'::regconfig, catalog_search_normalize(?))";

    public function __construct(private OfferPublication $publication) {}

    /**
     * @param  array<string, mixed>  $criteria
     * @return LengthAwarePaginator<int, Offer>
     */
    public function search(array $criteria): LengthAwarePaginator
    {
        $at = now();
        $query = $this->publication->eligible($at)->with([
            'supplier:id,slug,name,city,state,neighborhood',
            'category:id,slug,name',
            'images' => fn (HasMany $images) => $images->where('authorized_at', '<=', $at)->limit(1),
        ]);
        $term = $criteria['q'] ?? '';
        if ($term !== '') {
            $matchingCategories = Category::query()->select('id')->whereRaw('search_document @@ '.self::TERMS, [$term]);
            $matchingSuppliers = Supplier::query()->select('id')->whereRaw(
                "to_tsvector('pg_catalog.portuguese'::regconfig, catalog_search_normalize(name)) @@ ".self::TERMS,
                [$term],
            );
            $matches = Offer::query()->select('id')
                ->whereRaw('search_document @@ '.self::TERMS, [$term])
                ->unionAll(Offer::query()->select('id')->whereIn('category_id', $matchingCategories))
                ->unionAll(Offer::query()->select('id')->whereIn('supplier_id', $matchingSuppliers));
            $query->whereIn('offers.id', $matches);
        }

        $this->applyFilters($query, $criteria);
        $sort = $criteria['sort'] ?? 'relevance';
        if ($sort === 'relevance' && $term !== '') {
            $query->orderByRaw('ts_rank_cd(offers.search_document, '.self::TERMS.') DESC', [$term]);
        } elseif ($sort === 'price_asc') {
            $query->orderByRaw('offers.unit_price_cents ASC NULLS LAST');
        } elseif ($sort === 'price_desc') {
            $query->orderByRaw('offers.unit_price_cents DESC NULLS LAST');
        }

        $query->orderByRaw('COALESCE(offers.last_confirmed_at, offers.observed_at) DESC NULLS LAST')
            ->orderByDesc('offers.id');

        return $query->paginate((int) ($criteria['per_page'] ?? 24), ['offers.*'], 'page', (int) ($criteria['page'] ?? 1))
            ->appends($criteria);
    }

    /**
     * @param  Builder<Offer>  $query
     * @param  array<string, mixed>  $criteria
     */
    private function applyFilters(Builder $query, array $criteria): void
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
