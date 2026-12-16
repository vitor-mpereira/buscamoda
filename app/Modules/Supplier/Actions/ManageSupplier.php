<?php

namespace App\Modules\Supplier\Actions;

use App\Models\User;
use App\Modules\Catalog\Actions\OfferMediaStorage;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Identity\Actions\AuditLog;
use App\Modules\Supplier\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageSupplier
{
    public function __construct(private AuditLog $auditLog, private OfferMediaStorage $mediaStorage) {}

    /** @param array<string, mixed> $attributes */
    public function create(User $actor, array $attributes): Supplier
    {
        Gate::forUser($actor)->authorize('create', Supplier::class);

        try {
            return DB::transaction(function () use ($actor, $attributes): Supplier {
                $supplier = new Supplier($attributes);
                if (isset($attributes['status'])) {
                    $supplier->status = $attributes['status'];
                }
                $supplier->save();
                $this->audit($actor, $supplier, 'supplier.created', ['status' => $supplier->status]);

                return $supplier;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Já existe um fornecedor com esse identificador.']);
        }
    }

    /** @param array<string, mixed> $attributes */
    public function update(User $actor, Supplier $supplier, array $attributes): Supplier
    {
        try {
            return DB::transaction(function () use ($actor, $supplier, $attributes): Supplier {
                $current = $this->lock($supplier);
                Gate::forUser($actor)->authorize('update', $current);
                $current->fill($attributes);
                if (isset($attributes['status'])) {
                    $current->status = $attributes['status'];
                }
                $fields = array_keys($current->getDirty());
                if ($fields !== []) {
                    $current->save();
                    $this->audit($actor, $current, 'supplier.updated', ['fields' => $fields]);
                }

                return $current;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Já existe um fornecedor com esse identificador.']);
        }
    }

    public function archive(User $actor, Supplier $supplier): void
    {
        DB::transaction(function () use ($actor, $supplier): void {
            $current = $this->lock($supplier);
            Gate::forUser($actor)->authorize('delete', $current);
            $previous = $current->status;
            $current->forceFill(['status' => 'archived'])->save();
            $this->audit($actor, $current, 'supplier.archived', ['from' => $previous, 'to' => 'archived']);
        });
    }

    public function authorize(User $actor, Supplier $supplier, string $status, ?string $reference, ?string $expiresAt): Supplier
    {
        return DB::transaction(function () use ($actor, $supplier, $status, $reference, $expiresAt): Supplier {
            $current = $this->lock($supplier);
            Gate::forUser($actor)->authorize('manageAuthorization', $current);
            $previous = $current->authorization_status;
            if ($status === 'revoked' && $previous !== 'authorized') {
                throw ValidationException::withMessages(['authorization_status' => 'Só é possível revogar uma autorização registrada.']);
            }

            $current->authorization_status = $status;
            if ($status === 'authorized') {
                $current->authorization_reference = $reference;
                $current->authorized_at = CarbonImmutable::now('UTC');
                $current->authorization_expires_at = $expiresAt === null ? null : CarbonImmutable::parse($expiresAt, 'UTC');
            }

            $current->save();
            $changes = ['from' => $previous, 'to' => $status];
            if ($status === 'revoked') {
                $changes['paused_offers'] = Offer::whereBelongsTo($current)
                    ->where('status', 'published')->update(['status' => 'paused']);
                $images = OfferImage::whereHas('offer', fn ($offer) => $offer->whereBelongsTo($current))->whereNotNull('authorized_at');
                $keys = (clone $images)->pluck('object_key');
                $changes['invalidated_images'] = $images->update(['authorized_at' => null]);
                foreach ($keys as $key) {
                    $this->mediaStorage->queueDeletion($key);
                }
            }
            $this->audit($actor, $current, 'supplier.authorization_changed', $changes);

            return $current;
        });
    }

    private function lock(Supplier $supplier): Supplier
    {
        return Supplier::query()->lockForUpdate()->findOrFail($supplier->getKey());
    }

    /** @param array<string, mixed> $changes */
    private function audit(User $actor, Supplier $supplier, string $action, array $changes): void
    {
        $this->auditLog->record($actor, $action, 'supplier', $supplier->id, $changes);
    }
}
