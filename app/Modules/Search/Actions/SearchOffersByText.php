<?php

namespace App\Modules\Search\Actions;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Search\Infrastructure\EligibleSearchOffers;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchOffersByText
{
    private const TERMS = "plainto_tsquery('pg_catalog.portuguese'::regconfig, catalog_search_normalize(?))";

    public function __construct(private EligibleSearchOffers $offers) {}

    /**
     * @param  array<string, mixed>  $criteria
     * @return LengthAwarePaginator<int, Offer>
     */
    public function search(array $criteria): LengthAwarePaginator
    {
        $query = $this->offers->query();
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

        $this->offers->applyFilters($query, $criteria);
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
}
