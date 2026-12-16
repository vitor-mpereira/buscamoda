<?php

namespace App\Modules\Catalog\Import\Actions;

use App\Models\User;
use App\Modules\Catalog\Actions\ManageOffer;
use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Import\Csv\CatalogCsvReader;
use App\Modules\Catalog\Import\Csv\CatalogRowValidator;
use App\Modules\Catalog\Import\Csv\InvalidCatalogCsv;
use App\Modules\Catalog\Import\Models\CatalogImport;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Identity\Actions\AuditLog;
use App\Modules\Supplier\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * @phpstan-type CsvRow array{line: int, data: array<string, string|null>|null}
 * @phpstan-type ResultRow array{line: int, outcome: string, errors: array<string, list<string>>, offer_id: int|null, import_code: string|null}
 */
class ImportCatalog
{
    public function __construct(
        private CatalogCsvReader $reader,
        private CatalogRowValidator $validator,
        private OfferPublication $publication,
        private ManageOffer $offers,
        private AuditLog $audit,
    ) {}

    public function submit(User $actor, Supplier $supplier, string $content, bool $allowUnkeyed): CatalogImport
    {
        Gate::forUser($actor)->authorize('access-admin');
        $digest = $this->digest($content, $allowUnkeyed);
        $objectKey = 'catalog/imports/'.Str::uuid().'.csv';
        $disk = Storage::disk('local');
        $written = false;

        try {
            $import = DB::transaction(function () use ($actor, $supplier, $content, $allowUnkeyed, $digest, $objectKey, $disk, &$written): CatalogImport {
                $current = Supplier::query()->lockForUpdate()->findOrFail($supplier->id);
                $existing = CatalogImport::where('supplier_id', $current->id)->where('idempotency_key', $digest)->first();
                if ($existing !== null) {
                    return $existing;
                }

                $this->requireAuthorization($current);
                if (! $disk->put($objectKey, $content)) {
                    throw new RuntimeException('Não foi possível guardar o CSV no armazenamento privado.');
                }
                $written = true;

                $import = new CatalogImport;
                $import->forceFill([
                    'supplier_id' => $current->id,
                    'uploader_id' => $actor->id,
                    'storage_key' => $objectKey,
                    'idempotency_key' => $digest,
                    'allow_unkeyed' => $allowUnkeyed,
                ])->save();
                $this->audit->record($actor, 'catalog_import.received', 'catalog_import', $import->id, ['supplier_id' => $current->id]);

                return $import;
            });
        } catch (Throwable $exception) {
            if ($written) {
                $disk->delete($objectKey);
            }

            throw $exception;
        }

        return $import->status === 'pending' ? $this->process($actor, $import, false) : $import;
    }

    public function retry(User $actor, CatalogImport $import): CatalogImport
    {
        Gate::forUser($actor)->authorize('access-admin');

        return $this->process($actor, $import, true);
    }

    private function process(User $actor, CatalogImport $import, bool $retry): CatalogImport
    {
        return DB::transaction(function () use ($actor, $import, $retry): CatalogImport {
            $supplier = Supplier::query()->lockForUpdate()->findOrFail($import->supplier_id);
            $current = CatalogImport::query()->lockForUpdate()->findOrFail($import->id);
            if ($current->status !== 'pending' && (! $retry || ! in_array($current->status, ['partial', 'failed'], true))) {
                return $current;
            }
            $this->requireAuthorization($supplier);

            $content = Storage::disk('local')->get($current->storage_key);
            if ($content === null || ! hash_equals($current->idempotency_key, $this->digest($content, $current->allow_unkeyed))) {
                throw ValidationException::withMessages(['csv' => 'O CSV original está indisponível ou foi alterado. Envie um novo lote.']);
            }

            $current->forceFill([
                'status' => 'processing',
                'attempts' => $current->attempts + 1,
                'started_at' => CarbonImmutable::now('UTC'),
            ])->save();

            try {
                $rows = $this->reader->read($content);
            } catch (InvalidCatalogCsv $error) {
                return $this->finish($actor, $current, [], ['line' => $error->csvLine, 'message' => $error->getMessage()]);
            }

            return $this->finish($actor, $current, $this->importRows($actor, $supplier, $current, $rows));
        });
    }

    /**
     * @param  list<CsvRow>  $rows
     * @return list<ResultRow>
     */
    private function importRows(User $actor, Supplier $supplier, CatalogImport $import, array $rows): array
    {
        $categories = Category::where('active', true)->pluck('id', 'slug')->all();
        $result = [];
        foreach ($import->result_rows as $previous) {
            if ($previous['outcome'] !== 'rejected') {
                $result[$previous['line']] = $previous;
            }
        }

        $resolved = [];
        $identities = [];
        foreach ($rows as $row) {
            $data = $row['data'];
            if ($data === null) {
                continue;
            }

            $line = $row['line'];
            $code = $data['external_sku'];
            if ($code === null) {
                $identities[$line] = 'unkeyed:'.hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
            } else {
                $column = $this->validator->isInternalCode($code) ? 'import_code' : 'external_sku';
                $existing = $supplier->offers()->where($column, $code)->first();
                $resolved[$line] = $existing;
                $identities[$line] = $existing === null ? 'code:'.$code : 'offer:'.$existing->id;
            }
        }
        $counts = array_count_values($identities);

        foreach ($rows as $row) {
            $line = $row['line'];
            if (isset($result[$line])) {
                continue;
            }

            if ($row['data'] === null) {
                $result[$line] = $this->rejected($line, ['columns' => ['A linha deve conter as 13 colunas do modelo.']]);

                continue;
            }

            try {
                if ($counts[$identities[$line]] > 1) {
                    $this->validator->rejectDuplicate();
                }
                $existing = $resolved[$line] ?? null;
                $data = $this->validator->offerData($row['data'], $categories, $existing, $import->allow_unkeyed);
                $saved = $existing === null
                    ? $this->createOffer($actor, $supplier, $data)
                    : $this->offers->update($actor, $existing, $data);
                $result[$line] = [
                    'line' => $line,
                    'outcome' => $existing === null ? 'created' : ($saved->wasChanged() ? 'updated' : 'unchanged'),
                    'errors' => [],
                    'offer_id' => $saved->id,
                    'import_code' => $saved->import_code,
                ];
            } catch (ValidationException $exception) {
                $result[$line] = $this->rejected($line, $exception->errors());
            }
        }

        ksort($result, SORT_NUMERIC);

        return array_values($result);
    }

    /** @param array<string, mixed> $data */
    private function createOffer(User $actor, Supplier $supplier, array $data): Offer
    {
        $token = (string) Str::ulid();
        $data['slug'] = (Str::limit(Str::slug($data['title']), 210, '') ?: 'oferta').'-'.Str::lower($token);
        $data['supplier_id'] = $supplier->id;
        $offer = $this->offers->create($actor, $data);
        if ($data['external_sku'] === null) {
            $offer->forceFill(['import_code' => CatalogRowValidator::INTERNAL_PREFIX.$token])->save();
        }

        return $offer;
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @return ResultRow
     */
    private function rejected(int $line, array $errors): array
    {
        return ['line' => $line, 'outcome' => 'rejected', 'errors' => $errors, 'offer_id' => null, 'import_code' => null];
    }

    /**
     * @param  list<ResultRow>  $rows
     * @param  array{line: int, message: string}|null  $batchError
     */
    private function finish(User $actor, CatalogImport $import, array $rows, ?array $batchError = null): CatalogImport
    {
        $totals = ['rows' => count($rows), 'created' => 0, 'updated' => 0, 'unchanged' => 0, 'rejected' => 0];
        foreach ($rows as $row) {
            $totals[$row['outcome']]++;
        }

        $status = match (true) {
            $batchError !== null, $totals['rejected'] === $totals['rows'] => 'failed',
            $totals['rejected'] > 0 => 'partial',
            default => 'completed',
        };

        $import->forceFill([
            'status' => $status,
            'totals' => $totals,
            'result_rows' => $rows,
            'batch_error' => $batchError,
            'completed_at' => CarbonImmutable::now('UTC'),
        ])->save();
        $this->audit->record($actor, 'catalog_import.processed', 'catalog_import', $import->id, [
            'status' => $status,
            'attempt' => $import->attempts,
            'totals' => $totals,
        ]);

        return $import;
    }

    private function requireAuthorization(Supplier $supplier): void
    {
        if (! $this->publication->supplierIsAuthorized($supplier, now())) {
            throw ValidationException::withMessages(['supplier_id' => 'A importação exige fornecedor ativo e com autorização vigente.']);
        }
    }

    private function digest(string $content, bool $allowUnkeyed): string
    {
        return hash('sha256', 'csv-v1:'.($allowUnkeyed ? 'new:' : 'existing:').$content);
    }
}
