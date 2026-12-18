<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class CatalogAccess
{
    public function allows(?User $user, ?CarbonInterface $at = null): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        if (! $user->hasVerifiedEmail()) {
            return false;
        }

        $at ??= now();

        return DB::table('catalog_access_grants')->where('user_id', $user->getKey())
            ->whereNull('revoked_at')->where('starts_at', '<=', $at)->where('ends_at', '>', $at)->exists();
    }
}
