<?php

namespace App\Modules\Catalog\Import\Models;

use App\Modules\Supplier\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $completed_at
 * @property array<string, int> $totals
 * @property list<array{line: int, outcome: string, errors: array<string, list<string>>, offer_id: int|null, import_code: string|null}> $result_rows
 * @property array{line: int, message: string}|null $batch_error
 */
class CatalogImport extends Model
{
    protected $hidden = ['storage_key', 'idempotency_key'];

    protected $attributes = ['status' => 'pending', 'source_type' => 'csv', 'attempts' => 0, 'totals' => '[]', 'result_rows' => '[]'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'allow_unkeyed' => 'boolean',
            'totals' => 'array',
            'result_rows' => 'array',
            'batch_error' => 'array',
            'attempts' => 'integer',
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
