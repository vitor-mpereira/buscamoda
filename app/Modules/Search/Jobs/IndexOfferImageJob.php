<?php

namespace App\Modules\Search\Jobs;

use App\Modules\Search\Actions\IndexOfferImage;
use App\Modules\Search\Application\EmbeddingException;
use App\Modules\Search\Application\ImageEmbeddingTarget;
use App\Modules\Search\Infrastructure\CatalogImageIndex;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use InvalidArgumentException;
use Throwable;

final class IndexOfferImageJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const QUEUE = 'vision-index';

    public int $tries = 3;

    public int $timeout = 20;

    public int $uniqueFor = 3600;

    public function __construct(public readonly ImageEmbeddingTarget $target)
    {
        $this->onQueue(self::QUEUE);
    }

    public function uniqueId(): string
    {
        return hash('sha256', serialize($this->target));
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [15, 60];
    }

    public function handle(IndexOfferImage $index): void
    {
        $index->execute($this->target);
    }

    public function failed(?Throwable $exception): void
    {
        $error = match (true) {
            $exception instanceof EmbeddingException => 'inference_failed',
            $exception instanceof InvalidArgumentException => 'invalid_media',
            default => 'indexing_failed',
        };

        app(CatalogImageIndex::class)->storeResult($this->target, null, $error);
    }
}
