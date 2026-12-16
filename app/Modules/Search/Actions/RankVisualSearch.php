<?php

namespace App\Modules\Search\Actions;

use App\Modules\Catalog\Models\Offer;
use App\Modules\Search\Infrastructure\EligibleSearchOffers;
use App\Modules\Search\Models\VisualSearch;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class RankVisualSearch
{
    public function __construct(private EligibleSearchOffers $offers) {}

    /**
     * @param  array<string, mixed>  $criteria
     * @return LengthAwarePaginator<int, Offer>
     */
    public function rank(VisualSearch $search, array $criteria): LengthAwarePaginator
    {
        $activeVector = DB::table('search_requests')->where('id', $search->id)
            ->where('status', 'completed')->where('expires_at', '>', now())->select('vector');
        $matches = DB::table('image_embeddings as embeddings')
            ->join('offer_images as images', 'images.id', '=', 'embeddings.image_id')
            ->crossJoinSub($activeVector, 'visual_query')
            ->whereColumn('images.checksum', 'embeddings.image_checksum')
            ->where('images.authorized_at', '<=', now())
            ->where('embeddings.status', 'ready')
            ->where('embeddings.model_key', $search->model_key)
            ->where('embeddings.model_version', $search->model_version)
            ->select('images.offer_id')
            ->selectRaw('MIN(embeddings.vector <=> visual_query.vector) AS distance')
            ->groupBy('images.offer_id');

        $query = $this->offers->query()
            ->joinSub($matches, 'matches', fn (JoinClause $join) => $join->on('offers.id', '=', 'matches.offer_id'));
        $this->offers->applyFilters($query, $criteria);

        return $query->orderBy('matches.distance')
            ->orderByRaw('COALESCE(offers.last_confirmed_at, offers.observed_at) DESC NULLS LAST')
            ->orderByDesc('offers.id')
            ->paginate((int) ($criteria['per_page'] ?? 24), ['offers.*'], 'page', (int) ($criteria['page'] ?? 1))
            ->appends($criteria);
    }
}
