<?php

namespace App\Modules\Catalog\Http;

use App\Models\User;
use App\Modules\Catalog\Actions\ManageOfferImages;
use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OfferImageController
{
    public function __construct(private ManageOfferImages $images, private OfferPublication $publication) {}

    public function store(OfferImageRequest $request, Offer $offer): RedirectResponse|JsonResponse
    {
        return $this->save($request, $offer, null);
    }

    public function replace(OfferImageRequest $request, Offer $offer, OfferImage $image): RedirectResponse|JsonResponse
    {
        return $this->save($request, $offer, $image);
    }

    public function show(Offer $offer, OfferImage $image): StreamedResponse
    {
        Gate::authorize('view', $offer);
        $at = now();
        abort_unless($image->authorized_at?->lte($at) && $this->publication->supplierIsAuthorized($offer->supplier, $at), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($image->object_key), 404);

        return $disk->response($image->object_key, 'foto.webp', [
            'Content-Type' => $image->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, Offer $offer, OfferImage $image): RedirectResponse|Response
    {
        $this->images->remove($this->actor($request), $offer, $image);

        return $request->routeIs('api.*')
            ? response()->noContent()
            : to_route('admin.offers.show', $offer)->with('notice', 'Foto removida.');
    }

    private function save(OfferImageRequest $request, Offer $offer, ?OfferImage $image): RedirectResponse|JsonResponse
    {
        $upload = $request->file('image');
        abort_unless($upload instanceof UploadedFile, 422);
        $saved = $this->images->save(
            $this->actor($request), $offer, $upload,
            $request->string('origin')->toString(), $request->integer('sort_order', $image->sort_order ?? 0), $image,
        );

        return $request->routeIs('api.*')
            ? (new OfferImageResource($saved))->response()->setStatusCode($image === null ? 201 : 200)
            : to_route('admin.offers.show', $offer)->with('notice', 'Foto salva.');
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        return $actor;
    }
}
