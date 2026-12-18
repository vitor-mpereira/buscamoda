<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageCatalogAccess
{
    public function __construct(private AuditLog $audit) {}

    public function grant(User $actor, User $member, CarbonInterface $startsAt, CarbonInterface $endsAt, string $reason): int
    {
        abort_unless($actor->isAdministrator(), 403);
        $reason = trim($reason);
        if ($endsAt->lte($startsAt) || $reason === '' || mb_strlen($reason) > 255) {
            throw ValidationException::withMessages(['access' => 'Informe um motivo de até 255 caracteres e um término posterior ao início.']);
        }

        return DB::transaction(function () use ($actor, $member, $startsAt, $endsAt, $reason): int {
            $id = DB::table('catalog_access_grants')->insertGetId([
                'user_id' => $member->getKey(),
                'granted_by' => $actor->getKey(),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'source' => 'manual',
                'reason' => $reason,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->audit->record($actor, 'catalog_access.granted', 'catalog_access_grant', $id, [
                'user_id' => $member->getKey(),
                'starts_at' => $startsAt->toIso8601String(),
                'ends_at' => $endsAt->toIso8601String(),
                'source' => 'manual',
            ]);

            return $id;
        });
    }

    public function revoke(User $actor, int $grantId): void
    {
        abort_unless($actor->isAdministrator(), 403);

        DB::transaction(function () use ($actor, $grantId): void {
            $grant = DB::table('catalog_access_grants')->where('id', $grantId)->lockForUpdate()->first();
            abort_if($grant === null, 404);
            if ($grant->revoked_at !== null) {
                return;
            }

            DB::table('catalog_access_grants')->where('id', $grantId)->update([
                'revoked_at' => now(),
                'revoked_by' => $actor->getKey(),
                'updated_at' => now(),
            ]);
            $this->audit->record($actor, 'catalog_access.revoked', 'catalog_access_grant', $grantId, [
                'user_id' => $grant->user_id,
            ]);
        });
    }
}
