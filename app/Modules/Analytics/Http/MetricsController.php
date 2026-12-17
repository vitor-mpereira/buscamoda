<?php

namespace App\Modules\Analytics\Http;

use App\Modules\Catalog\Actions\OfferPublication;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

final class MetricsController
{
    public function __invoke(OfferPublication $publication): View
    {
        $now = now()->toImmutable();
        $offers = $publication->eligible($now);
        $feedback = DB::table('feedback')->where('type', 'search')
            ->where('created_at', '>=', $now->subDays(30));
        $responses = (clone $feedback)->count();
        $useful = $feedback->where('useful', true)->count();
        $events = DB::table('analytics_events')->where('created_at', '>=', $now->subDays(30));
        $eventCounts = (clone $events)->selectRaw('event, count(*) as total')
            ->groupBy('event')->pluck('total', 'event');
        $completed = (clone $events)->where('event', 'search_completed');
        $coverage = (clone $completed)->where('result_count', '>', 0)->count();
        $latencies = $completed->selectRaw('search_type, percentile_disc(0.95) within group (order by duration_ms) as p95')
            ->whereNotNull('duration_ms')->groupBy('search_type')->pluck('p95', 'search_type');

        return view('admin.metrics.index', [
            'activeSuppliers' => $publication->authorizedSuppliers($now)->count(),
            'publicOffers' => (clone $offers)->count(),
            'recentOffers' => $offers->whereBetween('last_confirmed_at', [$now->subDays(7), $now])->count(),
            'responses' => $responses,
            'useful' => $useful,
            'eventCounts' => $eventCounts,
            'coverage' => $coverage,
            'latencies' => $latencies,
        ]);
    }
}
