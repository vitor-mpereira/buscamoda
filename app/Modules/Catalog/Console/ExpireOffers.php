<?php

namespace App\Modules\Catalog\Console;

use App\Modules\Catalog\Models\Offer;
use App\Modules\Identity\Actions\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireOffers extends Command
{
    protected $signature = 'catalog:expire-offers';

    protected $description = 'Pausa ofertas publicadas cujo prazo de exibição acabou';

    public function handle(AuditLog $audit): int
    {
        $at = now();
        $count = 0;
        Offer::where('status', 'published')->where('expires_at', '<=', $at)
            ->eachById(function (Offer $offer) use ($at, $audit, &$count): void {
                $count += DB::transaction(function () use ($offer, $at, $audit): int {
                    $updated = Offer::whereKey($offer->id)
                        ->where('status', 'published')->where('expires_at', '<=', $at)
                        ->update(['status' => 'paused']);
                    if ($updated !== 0) {
                        $audit->record(null, 'offer.expired', 'offer', $offer->id, ['from' => 'published', 'to' => 'paused']);
                    }

                    return $updated;
                });
            });
        $this->info("Ofertas expiradas pausadas: {$count}");

        return self::SUCCESS;
    }
}
