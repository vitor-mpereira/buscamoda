<?php

namespace App\Modules\Search\Http;

final class VisualSearchResultsRequest extends SearchRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['q' => ['prohibited'], 'sort' => ['sometimes', 'required', 'in:relevance']] + parent::rules();
    }
}
