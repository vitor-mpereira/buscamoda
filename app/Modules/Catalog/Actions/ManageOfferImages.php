<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Identity\Actions\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

class ManageOfferImages
{
    public function __construct(
        private ManageOffer $offers,
        private OfferPublication $publication,
        private OfferMediaStorage $storage,
        private AuditLog $audit,
    ) {}

    public function save(User $actor, Offer $offer, UploadedFile $file, string $origin, int $order, ?OfferImage $image = null): OfferImage
    {
        Gate::forUser($actor)->authorize('update', $offer);
        $metadata = $this->storage->store($file);

        try {
            return DB::transaction(function () use ($actor, $offer, $metadata, $origin, $order, $image): OfferImage {
                $current = $this->offers->lockForWrite($offer);
                Gate::forUser($actor)->authorize('update', $current);
                $at = CarbonImmutable::now('UTC');
                if (! $this->publication->supplierIsAuthorized($current->supplier, $at)) {
                    throw ValidationException::withMessages(['image' => 'A foto exige fornecedor ativo e com autorização vigente.']);
                }

                $record = $image === null
                    ? new OfferImage(['offer_id' => $current->id])
                    : $current->images()->findOrFail($image->id);
                $previousKey = $image === null ? null : $record->object_key;
                $record->fill($metadata + ['origin' => $origin, 'sort_order' => $order]);
                $record->authorized_at = $at;
                $record->save();
                $this->audit->record($actor, $image === null ? 'offer.image_added' : 'offer.image_replaced', 'offer', $current->id, [
                    'image_id' => $record->id,
                ]);
                if ($previousKey !== null) {
                    $this->storage->queueDeletion($previousKey);
                }

                return $record;
            });
        } catch (Throwable $exception) {
            $this->storage->discardUpload($metadata['object_key']);

            throw $exception;
        }
    }

    public function remove(User $actor, Offer $offer, OfferImage $image): void
    {
        DB::transaction(function () use ($actor, $offer, $image): void {
            $current = $this->offers->lockForWrite($offer);
            Gate::forUser($actor)->authorize('removeMedia', $current);
            $record = $current->images()->findOrFail($image->id);
            $key = $record->object_key;
            $record->delete();
            $changes = ['image_id' => $record->id];
            if ($current->status === 'published' && ! $current->images()->where('authorized_at', '<=', now())->exists()) {
                $current->forceFill(['status' => 'paused'])->save();
                $changes['to'] = 'paused';
            }
            $this->audit->record($actor, 'offer.image_removed', 'offer', $current->id, $changes);
            $this->storage->queueDeletion($key);
        });
    }
}
