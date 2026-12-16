<?php

namespace App\Modules\Catalog\Http;

use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicOfferImageController
{
    public function __invoke(Offer $offer, OfferImage $image, OfferPublication $publication): StreamedResponse
    {
        $at = now();
        $extension = match ($image->mime) {
            'image/webp' => 'webp',
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            default => null,
        };
        abort_unless(
            $extension !== null && $image->authorized_at?->lte($at) && $publication->eligible($at)->whereKey($offer->id)->exists(),
            404,
        );
        $storage = Storage::disk('local');
        abort_unless($storage->exists($image->object_key), 404);

        return $storage->response($image->object_key, 'foto.'.$extension, [
            'Content-Type' => $image->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
