<?php

namespace App\Modules\Search\Http;

use App\Modules\Analytics\Actions\RecordEvent;
use App\Modules\Catalog\Actions\OfferPublication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class FeedbackController
{
    public function __invoke(Request $request, OfferPublication $publication, RecordEvent $events): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['search', 'offer_report'])],
            'useful' => ['exclude_unless:type,search', 'required', 'boolean'],
            'offer_slug' => ['exclude_unless:type,offer_report', 'required', 'string', 'max:255'],
            'reason_code' => ['exclude_unless:type,offer_report', 'required', Rule::in(['price', 'availability', 'incorrect_info', 'other'])],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);
        $isReport = $data['type'] === 'offer_report';
        $now = now();
        $offer = $isReport
            ? $publication->eligible($now)->where('slug', $data['offer_slug'])->firstOrFail()
            : null;

        DB::table('feedback')->insert([
            'type' => $data['type'],
            'offer_id' => $offer?->getKey(),
            'useful' => $isReport ? null : $request->boolean('useful'),
            'reason_code' => $data['reason_code'] ?? null,
            'message' => $data['message'] ?? null,
            'moderation_status' => $isReport ? 'pending' : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $events->record($isReport ? 'offer_reported' : 'search_feedback_submitted');

        return response()->json(['accepted' => true], 201);
    }
}
