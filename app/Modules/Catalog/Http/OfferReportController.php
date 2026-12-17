<?php

namespace App\Modules\Catalog\Http;

use App\Modules\Identity\Actions\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class OfferReportController
{
    public function index(Request $request): View
    {
        $status = $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'reviewed', 'dismissed'])],
        ])['status'] ?? 'pending';

        $reports = DB::table('feedback')
            ->leftJoin('offers', 'offers.id', '=', 'feedback.offer_id')
            ->where('feedback.type', 'offer_report')
            ->where('feedback.moderation_status', $status)
            ->select('feedback.*', 'offers.title as offer_title', 'offers.slug as offer_slug')
            ->orderBy('feedback.created_at')
            ->orderBy('feedback.id')
            ->paginate(25)->withQueryString();

        return view('admin.reports.index', compact('reports', 'status'));
    }

    public function update(Request $request, int $report, AuditLog $audit): RedirectResponse
    {
        $status = $request->validate([
            'status' => ['required', Rule::in(['reviewed', 'dismissed'])],
        ])['status'];

        DB::transaction(function () use ($request, $report, $status, $audit): void {
            $updated = DB::table('feedback')
                ->where('id', $report)
                ->where('type', 'offer_report')
                ->where('moderation_status', 'pending')
                ->update(['moderation_status' => $status, 'updated_at' => now()]);

            abort_unless($updated === 1, 404);
            $audit->record($request->user(), 'offer_report.moderated', 'feedback', $report, [
                'from' => 'pending',
                'to' => $status,
            ]);
        });

        return redirect()->route('admin.reports.index');
    }
}
