<?php

namespace App\Modules\Identity\Http;

use App\Models\User;
use App\Modules\Identity\Actions\ManageCatalogAccess;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class CatalogAccessController
{
    public function index(Request $request): View
    {
        $email = $request->validate(['email' => ['nullable', 'email', 'max:255']])['email'] ?? null;
        $members = User::query()->where('role', 'member');
        if ($email !== null) {
            $members->where('email', mb_strtolower($email));
        }
        $members = $members->orderBy('id')->paginate(20)->withQueryString();
        $grants = DB::table('catalog_access_grants')->whereIn('user_id', $members->pluck('id'))
            ->orderByDesc('id')->get()->groupBy('user_id');

        return view('admin.access.index', compact('members', 'grants', 'email'));
    }

    public function store(Request $request, User $user, ManageCatalogAccess $access): RedirectResponse
    {
        abort_unless($user->role === 'member', 404);
        $data = $request->validate([
            'starts_at' => ['required', 'date_format:Y-m-d'],
            'plan' => ['nullable', Rule::in(array_keys(config('catalog_plans')))],
            'ends_at' => ['exclude_if:plan,30-days,90-days,annual', 'required', 'date_format:Y-m-d', 'after:starts_at'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $start = CarbonImmutable::parse($data['starts_at'], config()->string('app.timezone'));
        $plan = isset($data['plan']) ? config('catalog_plans.'.$data['plan']) : null;
        $end = $plan === null
            ? CarbonImmutable::parse($data['ends_at'], config()->string('app.timezone'))
            : ($plan['days'] === null ? $start->addYearNoOverflow() : $start->addDays($plan['days']));
        $reason = $plan === null ? $data['reason'] : $plan['name'].' — '.$data['reason'];
        $access->grant($request->user(), $user, $start, $end, $reason);

        return to_route('admin.access.index', ['email' => $user->email])->with('status', 'Acesso concedido.');
    }

    public function destroy(Request $request, int $grant, ManageCatalogAccess $access): RedirectResponse
    {
        $access->revoke($request->user(), $grant);

        return to_route('admin.access.index')->with('status', 'Concessão revogada.');
    }
}
