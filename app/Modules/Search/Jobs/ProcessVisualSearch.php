<?php

namespace App\Modules\Search\Jobs;

use App\Modules\Analytics\Actions\RecordEvent;
use App\Modules\Search\Application\EmbeddingException;
use App\Modules\Search\Application\EmbeddingProvider;
use App\Modules\Search\Application\ImageInput;
use App\Modules\Search\Models\VisualSearch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class ProcessVisualSearch implements ShouldQueue
{
    use Queueable;

    public const QUEUE = 'vision-search';

    public int $tries = 2;

    public int $backoff = 5;

    public int $timeout = 20;

    public function __construct(public readonly string $searchId)
    {
        $this->onQueue(self::QUEUE);
    }

    public function handle(EmbeddingProvider $provider): void
    {
        $active = VisualSearch::query()->active()->whereKey($this->searchId);
        if ((clone $active)->update(['status' => 'processing']) === 0) {
            return;
        }

        $search = $active->first();
        if ($search === null || $search->temporary_object_key === null) {
            return;
        }

        if ($search->model_key !== config()->string('vision.model_key') || $search->model_version !== config()->string('vision.model_version')) {
            $this->failed();

            return;
        }

        $bytes = Storage::disk('visual_queries')->get($search->temporary_object_key);
        if ($bytes === null) {
            throw new RuntimeException('A imagem temporária da busca está indisponível.');
        }

        if ($search->expires_at->isPast()) {
            return;
        }

        $embedding = $provider->embedImage(new ImageInput($bytes, 'image/webp'));
        if ($embedding->modelKey !== $search->model_key || $embedding->modelVersion !== $search->model_version
            || $embedding->dimension() !== config()->integer('vision.dimension')) {
            throw new EmbeddingException('O embedding retornado é incompatível com a busca.');
        }

        try {
            VisualSearch::query()->active()->whereKey($this->searchId)->update([
                'status' => 'completed',
                'vector' => json_encode($embedding->vector, JSON_THROW_ON_ERROR),
            ]);
        } catch (QueryException) {
            throw new RuntimeException('Falha ao persistir o resultado temporário da busca.');
        }
    }

    public function failed(): void
    {
        $updated = VisualSearch::query()->active()->whereKey($this->searchId)->update(['status' => 'failed']);
        if ($updated > 0) {
            app(RecordEvent::class)->record('search_failed', 'image', failureCode: 'processing_error', deduplicationId: $this->searchId);
        }
    }
}
