<?php

namespace App\Modules\Search\Application;

final readonly class EmbeddingResult
{
    /** @param list<float> $vector */
    public function __construct(
        public string $modelKey,
        public string $modelVersion,
        public array $vector,
    ) {}

    public function dimension(): int
    {
        return count($this->vector);
    }
}
