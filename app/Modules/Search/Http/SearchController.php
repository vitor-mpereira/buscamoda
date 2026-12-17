<?php

namespace App\Modules\Search\Http;

use App\Modules\Analytics\Actions\RecordEvent;
use App\Modules\Search\Actions\SearchOffersByText;
use Throwable;

class SearchController
{
    public function __invoke(SearchRequest $request, SearchOffersByText $search, RecordEvent $events): SearchResultsResource
    {
        $initial = $request->integer('page', 1) === 1;
        $started = hrtime(true);
        if ($initial) {
            $events->record('search_submitted', 'text');
        }

        try {
            $results = $search->search($request->validated());
        } catch (Throwable $exception) {
            if ($initial) {
                $events->record('search_failed', 'text', failureCode: 'search_error');
            }

            throw $exception;
        }

        if ($initial) {
            $events->record('search_completed', 'text', (int) ((hrtime(true) - $started) / 1_000_000), $results->total());
        }

        return new SearchResultsResource($results);
    }
}
