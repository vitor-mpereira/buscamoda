<?php

namespace App\Modules\Analytics\Actions;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class RecordEvent
{
    public function record(
        string $event,
        ?string $searchType = null,
        ?int $durationMs = null,
        ?int $resultCount = null,
        ?string $failureCode = null,
        ?string $deduplicationId = null,
    ): void {
        try {
            DB::table('analytics_events')->insertOrIgnore([
                'event' => $event,
                'search_type' => $searchType,
                'duration_ms' => $durationMs,
                'result_count' => $resultCount,
                'failure_code' => $failureCode,
                'deduplication_key' => $deduplicationId === null ? null : hash('sha256', $event.':'.$deduplicationId),
                'created_at' => now(),
            ]);
        } catch (QueryException $exception) {
            report($exception);
        }
    }
}
