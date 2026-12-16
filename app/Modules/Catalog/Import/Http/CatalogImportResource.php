<?php

namespace App\Modules\Catalog\Import\Http;

use App\Modules\Catalog\Import\Models\CatalogImport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CatalogImport */
class CatalogImportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'supplier_id' => $this->supplier_id,
            'status' => $this->status,
            'allow_unkeyed' => $this->allow_unkeyed,
            'attempts' => $this->attempts,
            'totals' => (object) $this->totals,
            'batch_error' => $this->batch_error,
            'results' => $this->when(! $request->routeIs('api.admin.imports.index'), $this->result_rows),
            'started_at' => $this->started_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'report_url' => route('api.admin.imports.report', $this->id),
        ];
    }
}
