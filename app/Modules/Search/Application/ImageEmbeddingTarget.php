<?php

namespace App\Modules\Search\Application;

final readonly class ImageEmbeddingTarget
{
    public function __construct(
        public int $imageId,
        public string $checksum,
        public string $modelKey,
        public string $modelVersion,
    ) {}

    public function matchesConfiguredModel(): bool
    {
        return $this->modelKey === config()->string('vision.model_key')
            && $this->modelVersion === config()->string('vision.model_version');
    }
}
