<?php

namespace App\Modules\Catalog\Http;

use App\Modules\Catalog\Actions\OfferPublication;
use Illuminate\Http\Response;

final class SitemapController
{
    public function __invoke(OfferPublication $publication): Response
    {
        abort_unless(config('app.public_indexing'), 404);

        $at = now();
        $eligible = $publication->eligible($at);
        $suppliers = $publication->authorizedSuppliers($at)
            ->whereIn('id', (clone $eligible)->select('supplier_id'))
            ->orderBy('id')->limit(25000)->pluck('slug')
            ->map(fn (string $slug): string => route('public.suppliers.show', ['slug' => $slug], false));
        $offers = $eligible->orderBy('id')->limit(50000 - $suppliers->count())->pluck('slug')
            ->map(fn (string $slug): string => route('public.offers.show', ['slug' => $slug], false));

        return response()->view('sitemap', [
            'origin' => rtrim(config()->string('app.url'), '/'),
            'paths' => $suppliers->concat($offers),
        ], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
