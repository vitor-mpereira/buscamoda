<?php

namespace App\Modules\Supplier\Http;

use App\Models\User;
use App\Modules\Supplier\Actions\ManageSupplier;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SupplierController
{
    public function __construct(private ManageSupplier $management) {}

    public function index(Request $request): View|AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Supplier::class);

        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $query = Supplier::query()->orderBy('name')->orderBy('id');
        $search = $filters['q'] ?? '';
        if ($search !== '') {
            $query->whereLike('name', '%'.addcslashes($search, '\\%_').'%');
        }
        $suppliers = $query->paginate(20)->withQueryString();

        return $request->routeIs('api.*')
            ? SupplierResource::collection($suppliers)
            : view('admin.suppliers.index', ['suppliers' => $suppliers, 'search' => $search]);
    }

    public function create(): View
    {
        Gate::authorize('create', Supplier::class);

        return view('admin.suppliers.show', ['supplier' => new Supplier]);
    }

    public function show(Request $request, Supplier $supplier): View|SupplierResource
    {
        Gate::authorize('view', $supplier);

        return $request->routeIs('api.*')
            ? new SupplierResource($supplier)
            : view('admin.suppliers.show', ['supplier' => $supplier]);
    }

    public function store(SupplierRequest $request): RedirectResponse|JsonResponse
    {
        $supplier = $this->management->create($this->actor($request), $request->validated());

        return $request->routeIs('api.*')
            ? (new SupplierResource($supplier))->response()->setStatusCode(201)
            : to_route('admin.suppliers.show', $supplier)->with('notice', 'Fornecedor cadastrado.');
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse|SupplierResource
    {
        $updated = $this->management->update($this->actor($request), $supplier, $request->validated());

        return $request->routeIs('api.*')
            ? new SupplierResource($updated)
            : to_route('admin.suppliers.show', $updated)->with('notice', 'Fornecedor atualizado.');
    }

    public function destroy(Request $request, Supplier $supplier): RedirectResponse|Response
    {
        $this->management->archive($this->actor($request), $supplier);

        return $request->routeIs('api.*')
            ? response()->noContent()
            : to_route('admin.suppliers.index')->with('notice', 'Fornecedor arquivado.');
    }

    public function authorization(SupplierAuthorizationRequest $request, Supplier $supplier): RedirectResponse|SupplierResource
    {
        $updated = $this->management->authorize(
            $this->actor($request),
            $supplier,
            $request->string('authorization_status')->toString(),
            $request->validated('authorization_reference'),
            $request->validated('authorization_expires_at'),
        );

        return $request->routeIs('api.*')
            ? new SupplierResource($updated)
            : to_route('admin.suppliers.show', $updated)->with('notice', 'Autorização atualizada.');
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        return $actor;
    }
}
