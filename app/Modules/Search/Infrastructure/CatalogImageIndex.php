<?php

namespace App\Modules\Search\Infrastructure;

use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Search\Application\ImageEmbeddingTarget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class CatalogImageIndex
{
    public function __construct(private OfferPublication $publication) {}

    /** @return Builder<OfferImage> */
    public function eligibleImages(): Builder
    {
        $now = now();

        return OfferImage::query()
            ->where('authorized_at', '<=', $now)
            ->whereIn('offer_id', $this->publication->eligible($now)->select('id'));
    }

    public function matchingImage(ImageEmbeddingTarget $target): ?OfferImage
    {
        return $this->eligibleImages()->whereKey($target->imageId)->where('checksum', $target->checksum)->first();
    }

    public function isReady(ImageEmbeddingTarget $target): bool
    {
        return DB::table('image_embeddings')->where($this->identity($target))
            ->where('image_checksum', $target->checksum)->where('status', 'ready')->exists();
    }

    /** @return Builder<OfferImage> */
    public function needingIndex(string $modelKey, string $modelVersion, bool $retryFailed): Builder
    {
        return $this->eligibleImages()->whereNotExists(function (QueryBuilder $existing) use ($modelKey, $modelVersion, $retryFailed): void {
            $existing->from('image_embeddings')
                ->whereColumn('image_id', 'offer_images.id')
                ->whereColumn('image_checksum', 'offer_images.checksum')
                ->where('model_key', $modelKey)
                ->where('model_version', $modelVersion)
                ->whereIn('status', $retryFailed ? ['ready'] : ['ready', 'failed']);
        });
    }

    /** @param list<float>|null $vector */
    public function storeResult(ImageEmbeddingTarget $target, ?array $vector, ?string $errorCode = null): void
    {
        DB::transaction(function () use ($target, $vector, $errorCode): void {
            // Serialize with replacement, deletion and other jobs for the same image.
            $image = OfferImage::query()->lockForUpdate()->find($target->imageId);
            if ($image === null || $image->checksum !== $target->checksum
                || $this->matchingImage($target) === null || $this->isReady($target)) {
                return;
            }

            $now = now();
            DB::table('image_embeddings')->upsert([
                $this->identity($target) + [
                    'image_checksum' => $target->checksum,
                    'vector' => $vector === null ? null : json_encode($vector, JSON_THROW_ON_ERROR),
                    'status' => $vector === null ? 'failed' : 'ready',
                    'error_code' => $errorCode,
                    'indexed_at' => $vector === null ? null : $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ], ['image_id', 'model_key', 'model_version'], [
                'image_checksum', 'vector', 'status', 'error_code', 'indexed_at', 'updated_at',
            ]);
        });
    }

    /** @return array{image_id: int, model_key: string, model_version: string} */
    private function identity(ImageEmbeddingTarget $target): array
    {
        return ['image_id' => $target->imageId, 'model_key' => $target->modelKey, 'model_version' => $target->modelVersion];
    }
}
