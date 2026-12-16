<?php

namespace App\Modules\Catalog\Import\Csv;

use App\Modules\Catalog\Models\Offer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogRowValidator
{
    public const INTERNAL_PREFIX = '~BM-';

    /**
     * @param  array<string, string|null>  $row
     * @param  array<string, int>  $categories
     * @return array<string, mixed>
     */
    public function offerData(array $row, array $categories, ?Offer $offer, bool $allowUnkeyed): array
    {
        $code = $row['external_sku'];

        $validator = Validator::make($row, [
            'external_sku' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'category_slug' => ['required', 'string', 'max:255', Rule::in(array_keys($categories))],
            'description' => ['nullable', 'string', 'max:4000'],
            'color' => ['nullable', 'string', 'max:255'],
            'material' => ['nullable', 'string', 'max:255'],
            'size_info' => ['nullable', 'string', 'max:255'],
            'unit_price_cents' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'min_order_qty' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'availability' => ['nullable', Rule::in(['available', 'unavailable', 'unknown'])],
            'observed_at' => [
                'nullable',
                'regex:/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-](?:0\d|1[0-4]):[0-5]\d)\z/',
                'date', 'before_or_equal:now',
            ],
            'image_reference' => ['nullable', 'regex:/\Afoto:[1-9][0-9]{0,18}\z/'],
            'source_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
        ], [
            'category_slug.in' => 'Informe o identificador de uma categoria ativa.',
            'observed_at.regex' => 'Informe a data da informação em ISO 8601 com fuso horário.',
            'image_reference.regex' => 'Use o identificador foto:ID de uma foto autorizada já vinculada à oferta, ou deixe em branco.',
        ]);

        $validator->after(function ($validator) use ($row, $code, $offer, $allowUnkeyed): void {
            if ($code === null && ! $allowUnkeyed) {
                $validator->errors()->add('external_sku', 'Informe o SKU ou o código interno do relatório. Para criar uma oferta nova, confirme a inclusão de linhas sem SKU.');
            }
            if ($code !== null && $this->isInternalCode($code) && $offer === null) {
                $validator->errors()->add('external_sku', 'O código interno não pertence a uma oferta deste fornecedor.');
            }
            if ($offer?->status === 'archived') {
                $validator->errors()->add('external_sku', 'Este identificador pertence a uma oferta arquivada.');
            }

            $reference = $row['image_reference'];
            if ($reference !== null && ! $validator->errors()->has('image_reference')) {
                $id = filter_var(substr($reference, 5), FILTER_VALIDATE_INT);
                if ($id === false || $offer === null || ! $offer->images()->whereKey($id)->where('authorized_at', '<=', now())->exists()) {
                    $validator->errors()->add('image_reference', 'A foto precisa estar autorizada e já vinculada a esta oferta.');
                }
            }

            $source = $row['source_url'];
            if ($source !== null && (is_string(parse_url($source, PHP_URL_USER)) || is_string(parse_url($source, PHP_URL_PASS)))) {
                $validator->errors()->add('source_url', 'A página de origem deve ser informada sem credenciais.');
            }
        });

        $data = $validator->validate();
        $data['category_id'] = $categories[$data['category_slug']];
        $data['external_sku'] = $code !== null && $this->isInternalCode($code) ? $offer?->external_sku : $code;
        $data['unit_price_cents'] = isset($data['unit_price_cents']) ? (int) $data['unit_price_cents'] : null;
        $data['min_order_qty'] = isset($data['min_order_qty']) ? (int) $data['min_order_qty'] : null;
        $data['availability'] = $data['availability'] ?? 'unknown';
        $data['observed_at'] = isset($data['observed_at']) ? CarbonImmutable::parse($data['observed_at'])->utc() : null;
        unset($data['image_reference'], $data['category_slug']);

        return $data;
    }

    public function isInternalCode(string $code): bool
    {
        return str_starts_with($code, self::INTERNAL_PREFIX);
    }

    public function rejectDuplicate(): never
    {
        throw ValidationException::withMessages(['external_sku' => 'A mesma oferta aparece mais de uma vez neste lote.']);
    }
}
