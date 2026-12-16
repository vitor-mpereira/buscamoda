<?php

namespace App\Modules\Catalog\Console;

use App\Modules\Catalog\Actions\OfferMediaStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use stdClass;

class PurgeOfferMedia extends Command
{
    protected $signature = 'catalog:purge-media';

    protected $description = 'Tenta novamente a remoção de fotos retiradas do catálogo';

    public function handle(OfferMediaStorage $storage): int
    {
        $pending = false;
        DB::table('catalog_media_deletions')->eachById(function (stdClass $entry) use ($storage, &$pending): void {
            if (! $storage->retryDeletion($entry->object_key)) {
                $pending = true;
            }
        });

        if ($pending) {
            $this->warn('Algumas fotos ainda aguardam remoção no armazenamento.');

            return self::FAILURE;
        }

        $this->info('A fila de remoção de fotos está vazia.');

        return self::SUCCESS;
    }
}
