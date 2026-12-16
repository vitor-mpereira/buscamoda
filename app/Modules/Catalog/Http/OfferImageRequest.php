<?php

namespace App\Modules\Catalog\Http;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class OfferImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('offer'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:8192'],
            'origin' => ['required', 'string', 'max:255'],
            'authorized' => ['required', 'accepted'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
