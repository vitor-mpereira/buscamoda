<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Identity\Actions\AuditLog;
use App\Modules\Supplier\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageOffer
{
    public function __construct(private OfferPublication $publication, private AuditLog $audit) {}

    /** @param array<string, mixed> $attributes */
    public function create(User $actor, array $attributes): Offer
    {
        Gate::forUser($actor)->authorize('create', Offer::class);

        try {
            return DB::transaction(function () use ($actor, $attributes): Offer {
                $supplier = Supplier::query()->lockForUpdate()->findOrFail($attributes['supplier_id']);
                if ($supplier->status === 'archived') {
                    throw ValidationException::withMessages(['supplier_id' => 'Selecione um fornecedor que não esteja arquivado.']);
                }

                $offer = Offer::create($attributes);
                $this->audit->record($actor, 'offer.created', 'offer', $offer->id, ['status' => 'draft']);

                return $offer;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $this->duplicate($exception);
        }
    }

    /** @param array<string, mixed> $attributes */
    public function update(User $actor, Offer $offer, array $attributes): Offer
    {
        try {
            return DB::transaction(function () use ($actor, $offer, $attributes): Offer {
                $current = $this->lockForWrite($offer);
                Gate::forUser($actor)->authorize('update', $current);
                unset($attributes['supplier_id']);
                $current->fill($attributes);
                $fields = array_keys($current->getDirty());
                if ($fields !== []) {
                    $previous = $current->status;
                    if ($previous === 'published') {
                        $current->forceFill(['status' => 'paused', 'last_confirmed_at' => null, 'expires_at' => null]);
                    }
                    $current->save();
                    $this->audit->record($actor, 'offer.updated', 'offer', $current->id, [
                        'fields' => $fields, 'from' => $previous, 'to' => $current->status,
                    ]);
                }

                return $current;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $this->duplicate($exception);
        }
    }

    public function publish(User $actor, Offer $offer): Offer
    {
        return DB::transaction(function () use ($actor, $offer): Offer {
            $current = $this->lockForWrite($offer);
            Gate::forUser($actor)->authorize('update', $current);
            $at = CarbonImmutable::now('UTC');
            if (! $this->publication->publishable($at)->whereKey($current->id)->exists()) {
                throw ValidationException::withMessages([
                    'publication' => 'Para publicar, confirme o título, a categoria ativa, o fornecedor ativo e autorizado e pelo menos uma foto autorizada.',
                ]);
            }

            $previous = $current->status;
            $expiresAt = $at->addDays(max(1, (int) config('catalog.offer_validity_days')));
            $current->forceFill(['status' => 'published', 'last_confirmed_at' => $at, 'expires_at' => $expiresAt])->save();
            $this->audit->record($actor, 'offer.published', 'offer', $current->id, [
                'from' => $previous, 'to' => 'published', 'expires_at' => $expiresAt->toISOString(),
            ]);

            return $current;
        });
    }

    public function pause(User $actor, Offer $offer): Offer
    {
        return $this->changeStatus($actor, $offer, 'paused');
    }

    public function archive(User $actor, Offer $offer): void
    {
        $this->changeStatus($actor, $offer, 'archived');
    }

    private function changeStatus(User $actor, Offer $offer, string $status): Offer
    {
        return DB::transaction(function () use ($actor, $offer, $status): Offer {
            $current = $this->lockForWrite($offer);
            Gate::forUser($actor)->authorize($status === 'archived' ? 'delete' : 'update', $current);
            $previous = $current->status;
            if ($status === 'paused' && $previous !== 'published') {
                throw ValidationException::withMessages(['publication' => 'Só é possível pausar uma oferta publicada.']);
            }

            $current->forceFill(['status' => $status])->save();
            $this->audit->record($actor, 'offer.'.$status, 'offer', $current->id, ['from' => $previous, 'to' => $status]);

            return $current;
        });
    }

    public function lockForWrite(Offer $offer): Offer
    {
        // A revogação também bloqueia o fornecedor antes de alterar suas ofertas e fotos.
        Supplier::query()->lockForUpdate()->findOrFail($offer->supplier_id);

        return Offer::query()->lockForUpdate()->findOrFail($offer->id);
    }

    private function duplicate(UniqueConstraintViolationException $exception): never
    {
        if (str_contains($exception->getMessage(), 'offers_supplier_id_external_sku_unique')) {
            throw ValidationException::withMessages(['external_sku' => 'Este fornecedor já tem uma oferta com esse SKU.']);
        }

        throw ValidationException::withMessages(['slug' => 'Já existe uma oferta com esse identificador.']);
    }
}
