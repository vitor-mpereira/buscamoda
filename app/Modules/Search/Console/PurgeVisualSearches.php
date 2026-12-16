<?php

namespace App\Modules\Search\Console;

use App\Modules\Search\Models\VisualSearch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class PurgeVisualSearches extends Command
{
    protected $signature = 'search:purge-expired';

    protected $description = 'Remove imagens e vetores das buscas visuais expiradas';

    public function handle(): int
    {
        $now = now();
        $expired = VisualSearch::query()->where('expires_at', '<=', $now);
        (clone $expired)->where('status', '<>', 'expired')->update(['status' => 'expired', 'vector' => null]);

        $retryNeeded = false;
        (clone $expired)->whereNotNull('temporary_object_key')->select(['id', 'temporary_object_key'])
            ->eachById(function (VisualSearch $search) use (&$retryNeeded): void {
                try {
                    $removed = $search->temporary_object_key !== null
                        && Storage::disk('visual_queries')->delete($search->temporary_object_key);
                } catch (Throwable) {
                    $removed = false;
                }

                if ($removed) {
                    VisualSearch::query()->whereKey($search->id)->update(['temporary_object_key' => null]);
                } else {
                    $retryNeeded = true;
                }
            });

        // Preserve only the receipt for 24 hours so the originating session can receive 410.
        $expired->where('expires_at', '<=', $now->copy()->subDay())->whereNull('temporary_object_key')->delete();

        if ($retryNeeded) {
            $this->warn('Algumas imagens expiradas aguardam nova tentativa de remoção.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
