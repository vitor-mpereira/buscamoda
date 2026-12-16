<?php

namespace App\Modules\Catalog\Http;

use App\Models\User;
use App\Modules\Catalog\Actions\ManageOffer;
use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class OfferController
{
    public function __construct(private ManageOffer $management, private OfferPublication $publication) {}

    public function index(Request $request): View|AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Offer::class);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $search = $filters['q'] ?? '';
        $query = Offer::query()->with(['supplier', 'category'])->orderByDesc('id');
        if ($search !== '') {
            $query->whereLike('title', '%'.addcslashes($search, '\\%_').'%');
        }
        $offers = $query->paginate(20)->withQueryString();

        return $request->routeIs('api.*')
            ? OfferResource::collection($offers)
            : view('admin.offers.index', ['offers' => $offers, 'search' => $search]);
    }

    public function create(): View
    {
        Gate::authorize('create', Offer::class);

        return view('admin.offers.show', [
            'offer' => new Offer,
            'suppliers' => Supplier::where('status', '<>', 'archived')->orderBy('name')->get(['id', 'name']),
            'categories' => $this->categories(),
            'visible' => false,
            'previewMedia' => false,
        ]);
    }

    public function show(Request $request, Offer $offer): View|OfferResource
    {
        Gate::authorize('view', $offer);
        $offer->load(['supplier', 'category', 'images']);
        $now = now();
        $visible = $this->publication->eligible($now)->whereKey($offer->id)->exists();
        $offer->setAttribute('publicly_visible', $visible);

        return $request->routeIs('api.*') ? new OfferResource($offer) : view('admin.offers.show', [
            'offer' => $offer,
            'categories' => $this->categories(),
            'visible' => $visible,
            'previewMedia' => $this->publication->supplierIsAuthorized($offer->supplier, $now),
        ]);
    }

    public function store(OfferRequest $request): RedirectResponse|JsonResponse
    {
        $offer = $this->management->create($this->actor($request), $request->offerData());

        return $request->routeIs('api.*')
            ? (new OfferResource($offer))->response()->setStatusCode(201)
            : to_route('admin.offers.show', $offer)->with('notice', 'Oferta cadastrada como rascunho.');
    }

    public function update(OfferRequest $request, Offer $offer): RedirectResponse|OfferResource
    {
        return $this->changed($request, $this->management->update($this->actor($request), $offer, $request->offerData()), 'Oferta atualizada.');
    }

    public function publish(Request $request, Offer $offer): RedirectResponse|OfferResource
    {
        Gate::authorize('update', $offer);
        $request->validate(['confirmed' => ['required', 'accepted']]);

        return $this->changed($request, $this->management->publish($this->actor($request), $offer), 'Publicação registrada.');
    }

    public function pause(Request $request, Offer $offer): RedirectResponse|OfferResource
    {
        return $this->changed($request, $this->management->pause($this->actor($request), $offer), 'Oferta pausada.');
    }

    public function destroy(Request $request, Offer $offer): RedirectResponse|Response
    {
        $this->management->archive($this->actor($request), $offer);

        return $request->routeIs('api.*')
            ? response()->noContent()
            : to_route('admin.offers.index')->with('notice', 'Oferta arquivada.');
    }

    private function changed(Request $request, Offer $offer, string $notice): RedirectResponse|OfferResource
    {
        if (! $request->routeIs('api.*')) {
            return to_route('admin.offers.show', $offer)->with('notice', $notice);
        }
        $offer->setAttribute('publicly_visible', $this->publication->eligible(now())->whereKey($offer->id)->exists());

        return new OfferResource($offer);
    }

    /** @return Collection<int, Category> */
    private function categories(): Collection
    {
        return Category::orderBy('name')->get(['id', 'name', 'active']);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        return $actor;
    }
}
