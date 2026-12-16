<?php

namespace App\Modules\Catalog\Http;

use App\Modules\Catalog\Models\Offer;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $offer = $this->route('offer');

        return $offer instanceof Offer ? Gate::allows('update', $offer) : Gate::allows('create', Offer::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $offer = $this->route('offer');
        $updating = $offer instanceof Offer;
        $required = $updating ? ['sometimes', 'required'] : ['required'];
        $slug = Rule::unique('offers', 'slug');
        if ($updating) {
            $slug->ignore($offer);
        }

        return [
            'supplier_id' => $updating ? ['prohibited'] : ['required', 'integer', 'exists:suppliers,id'],
            'category_id' => [...$required, 'integer', 'exists:categories,id'],
            'title' => [...$required, 'string', 'max:255'],
            'slug' => [...$required, 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug],
            'external_sku' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:4000'],
            'color' => ['nullable', 'string', 'max:255'],
            'material' => ['nullable', 'string', 'max:255'],
            'size_info' => ['nullable', 'string', 'max:255'],
            'unit_price_cents' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'min_order_qty' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'availability' => ['sometimes', 'required', Rule::in(['available', 'unavailable', 'unknown'])],
            'source_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'observed_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    /** @return array<string, mixed> */
    public function offerData(): array
    {
        $data = $this->validated();
        if (isset($data['observed_at'])) {
            $data['observed_at'] = CarbonImmutable::parse($data['observed_at'], 'UTC')->utc();
        }

        return $data;
    }
}
