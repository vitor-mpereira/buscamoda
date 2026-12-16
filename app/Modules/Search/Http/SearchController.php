<?php

namespace App\Modules\Search\Http;

use App\Modules\Search\Actions\SearchOffersByText;

class SearchController
{
    public function __invoke(SearchRequest $request, SearchOffersByText $search): SearchResultsResource
    {
        return new SearchResultsResource($search->search($request->validated()));
    }
}
