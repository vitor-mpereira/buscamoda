<?php

namespace App\Modules\Search\Http;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $list = ['sometimes', 'required', 'array', 'list', 'max:20'];
        $region = ['required', 'string', 'max:80', 'regex:/\A[^\x00]*\z/u'];

        return [
            'q' => ['nullable', 'string', 'max:120', 'regex:/\A[^\x00]*\z/u'],
            'category' => $list,
            'category.*' => ['required', 'string', 'max:100', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
            'state' => $list,
            'state.*' => ['required', Rule::in(['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'])],
            'city' => $list,
            'city.*' => $region,
            'neighborhood' => $list,
            'neighborhood.*' => $region,
            'price_min_cents' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
            'price_max_cents' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647', Rule::when($this->filled('price_min_cents'), 'gte:price_min_cents')],
            'max_min_order_qty' => ['sometimes', 'required', 'integer', 'min:1', 'max:2147483647'],
            'availability' => ['sometimes', 'required', Rule::in(['available', 'unavailable', 'unknown'])],
            'sort' => ['sometimes', 'required', Rule::in(['relevance', 'price_asc', 'price_desc', 'recent'])],
            'page' => ['sometimes', 'required', 'integer', 'min:1', 'max:10000'],
            'per_page' => ['sometimes', 'required', 'integer', 'min:1', 'max:48'],
        ];
    }
}
