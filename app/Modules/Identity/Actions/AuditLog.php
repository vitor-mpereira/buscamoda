<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AuditLog
{
    /** @param array<string, mixed> $changes */
    public function record(?User $actor, string $action, string $entity, int $id, array $changes): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'entity_type' => $entity,
            'entity_id' => $id,
            'redacted_changes' => json_encode($changes, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
