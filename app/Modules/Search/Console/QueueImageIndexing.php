<?php

namespace App\Modules\Search\Console;

use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Search\Application\ImageEmbeddingTarget;
use App\Modules\Search\Infrastructure\CatalogImageIndex;
use App\Modules\Search\Jobs\IndexOfferImageJob;
use Illuminate\Console\Command;

final class QueueImageIndexing extends Command
{
    protected $signature = 'search:index-images {--retry-failed : Reenfileira também as falhas da versão configurada}';

    protected $description = 'Enfileira a indexação das fotos elegíveis para a versão configurada';

    public function handle(CatalogImageIndex $index): int
    {
        $modelKey = config()->string('vision.model_key');
        $modelVersion = config()->string('vision.model_version');
        $index->needingIndex($modelKey, $modelVersion, (bool) $this->option('retry-failed'))
            ->select(['id', 'checksum'])
            ->eachById(function (OfferImage $image) use ($modelKey, $modelVersion): void {
                IndexOfferImageJob::dispatch(new ImageEmbeddingTarget($image->id, $image->checksum, $modelKey, $modelVersion));
            });

        $this->info('Varredura das fotos elegíveis concluída.');

        return self::SUCCESS;
    }
}
