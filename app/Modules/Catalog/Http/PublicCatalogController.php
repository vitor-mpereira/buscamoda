<?php

namespace App\Modules\Catalog\Http;

use App\Modules\Analytics\Actions\RecordEvent;
use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Models\OfferImage;
use App\Modules\Search\Http\SearchOfferResource;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class PublicCatalogController
{
    public function __construct(private OfferPublication $publication) {}

    public function offer(string $slug, Request $request, RecordEvent $events): Response
    {
        $offer = $this->publication->eligible(now())->where('slug', $slug)
            ->with(['category:id,slug,name', 'supplier:id,slug,name,description,city,state,neighborhood,contact_type,official_contact',
                'images' => fn ($query) => $query->where('authorized_at', '<=', now())])->firstOrFail();
        $related = $this->publication->eligible(now())->where('category_id', $offer->category_id)->where('offers.id', '<>', $offer->id)
            ->with(['category:id,slug,name', 'supplier:id,slug,name,city,state,neighborhood',
                'images' => fn ($query) => $query->where('authorized_at', '<=', now())->limit(1)])->limit(4)->get();

        if (! $request->isMethod('HEAD') && $request->header('Purpose') !== 'prefetch' && $request->header('Sec-Purpose') !== 'prefetch') {
            $events->record('offer_viewed');
        }

        $detail = $this->offerData($offer, true);

        return Inertia::render('OfferDetail', ['offer' => $detail, 'related' => $related->map(fn (Offer $item) => $this->offerData($item))->all()])
            ->withViewData([
                'catalogOffer' => $detail,
                'pageTitle' => $offer->title.' | '.config('app.name'),
                'pageDescription' => Str::limit(Str::squish(strip_tags($offer->description ?: $offer->title)), 160),
                'canonical' => rtrim(config()->string('app.url'), '/').route('public.offers.show', ['slug' => $offer->slug], false),
            ]);
    }

    public function suppliers(Request $request): Response
    {
        $criteria = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'state' => ['nullable', 'string', 'size:2']]);
        $eligible = $this->publication->eligible(now())->select('offers.id');
        $query = $this->publication->authorizedSuppliers(now())
            ->withCount(['offers as offers_count' => fn (Builder $offers) => $offers->whereIn('id', clone $eligible)])
            ->whereHas('offers', fn (Builder $offers) => $offers->whereIn('id', clone $eligible));
        if (($criteria['q'] ?? '') !== '') {
            $query->where('name', 'ilike', '%'.str_replace(['%', '_'], ['\%', '\_'], $criteria['q']).'%');
        }
        if (($criteria['state'] ?? '') !== '') {
            $query->where('state', strtoupper($criteria['state']));
        }

        return Inertia::render('Suppliers', ['suppliers' => $query->orderBy('name')->get()->map(fn (Supplier $supplier) => $this->supplierData($supplier))->all(), 'filters' => $criteria]);
    }

    public function supplier(string $slug): Response
    {
        $supplier = $this->publication->authorizedSuppliers(now())->where('slug', $slug)->firstOrFail();
        $offers = $this->publication->eligible(now())->where('supplier_id', $supplier->id)
            ->with(['category:id,slug,name', 'supplier:id,slug,name,city,state,neighborhood',
                'images' => fn ($query) => $query->where('authorized_at', '<=', now())->limit(1)])->orderByDesc('last_confirmed_at')->get();
        abort_if($offers->isEmpty(), 404);

        $profile = $this->supplierData($supplier, true);
        $publicOffers = $offers->map(fn (Offer $offer) => $this->offerData($offer))->all();

        return Inertia::render('SupplierDetail', ['supplier' => $profile, 'offers' => $publicOffers])
            ->withViewData([
                'catalogSupplier' => $profile,
                'catalogOffers' => $publicOffers,
                'pageTitle' => $supplier->name.' | '.config('app.name'),
                'pageDescription' => Str::limit(Str::squish(strip_tags($supplier->description ?: 'Ofertas vigentes de '.$supplier->name)), 160),
                'canonical' => rtrim(config()->string('app.url'), '/').route('public.suppliers.show', ['slug' => $supplier->slug], false),
            ]);
    }

    /** @return array<string, mixed> */
    private function offerData(Offer $offer, bool $detail = false): array
    {
        $data = (new SearchOfferResource($offer))->resolve();
        if ($detail) {
            $data = array_replace($data, ['description' => $offer->description, 'color' => $offer->color, 'material' => $offer->material, 'size_info' => $offer->size_info,
                'supplier' => $this->supplierData($offer->supplier, true),
                'images' => $offer->images->map(fn (OfferImage $image) => ['url' => route('api.catalog.offer-image', ['offer' => $offer->slug, 'image' => $image->id], false), 'alt' => 'Foto de '.$offer->title])->all()]);
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function supplierData(Supplier $supplier, bool $contact = false): array
    {
        $data = ['slug' => $supplier->slug, 'name' => $supplier->name, 'description' => $supplier->description, 'city' => $supplier->city,
            'state' => $supplier->state, 'neighborhood' => $supplier->neighborhood, 'offers_count' => $supplier->offers_count ?? null];
        if ($contact) {
            $data['contact'] = match ($supplier->contact_type) {
                'email' => ['label' => 'Enviar e-mail', 'url' => 'mailto:'.$supplier->official_contact],
                'whatsapp' => ['label' => 'Falar no WhatsApp', 'url' => 'https://wa.me/'.ltrim((string) $supplier->official_contact, '+')],
                default => null,
            };
        }

        return $data;
    }
}
