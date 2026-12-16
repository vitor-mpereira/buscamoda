<?php

namespace App\Modules\Search\Actions;

use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Search\Application\EmbeddingException;
use App\Modules\Search\Application\EmbeddingProvider;
use App\Modules\Search\Application\ImageEmbeddingTarget;
use App\Modules\Search\Application\ImageInput;
use App\Modules\Search\Infrastructure\CatalogImageIndex;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class IndexOfferImage
{
    public function __construct(private CatalogImageIndex $index, private EmbeddingProvider $provider) {}

    public function execute(ImageEmbeddingTarget $target): void
    {
        if (! $target->matchesConfiguredModel() || $this->index->isReady($target)) {
            return;
        }

        $image = $this->index->matchingImage($target);
        if ($image === null) {
            return;
        }

        $input = $this->readImage($image);
        // Reading object storage can take time. Recheck eligibility before sending bytes.
        if ($this->index->matchingImage($target) === null) {
            return;
        }

        $embedding = $this->provider->embedImage($input);
        if ($embedding->modelKey !== $target->modelKey || $embedding->modelVersion !== $target->modelVersion
            || $embedding->dimension() !== config()->integer('vision.dimension')) {
            throw new EmbeddingException('O provedor retornou um embedding incompatível com a indexação.');
        }

        $this->index->storeResult($target, $embedding->vector);
    }

    private function readImage(OfferImage $image): ImageInput
    {
        try {
            $stream = Storage::disk('local')->readStream($image->object_key);
        } catch (Throwable) {
            throw new RuntimeException('Falha ao abrir a foto privada do catálogo.');
        }

        if (! is_resource($stream)) {
            throw new RuntimeException('A foto privada do catálogo está indisponível.');
        }

        try {
            $bytes = stream_get_contents($stream, ImageInput::MAX_BYTES + 1);
        } finally {
            fclose($stream);
        }

        if ($bytes === false) {
            throw new RuntimeException('Falha ao ler a foto privada do catálogo.');
        }

        if (! hash_equals($image->checksum, hash('sha256', $bytes))) {
            throw new InvalidArgumentException('A foto privada diverge do checksum do catálogo.');
        }

        return new ImageInput($bytes, $image->mime);
    }
}
