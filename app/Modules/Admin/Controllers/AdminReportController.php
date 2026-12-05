<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ReportComplaint;
use App\Models\User;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $reason = trim($request->string('reason')->toString());

        $query = ReportComplaint::query()
            ->with(['reporter:id,name,email', 'reviewer:id,name', 'reportable'])
            ->orderByRaw("CASE WHEN status IN ('open', 'investigating') THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        if (in_array($status, ['open', 'investigating', 'resolved', 'dismissed'], true)) {
            $query->where('status', $status);
        }

        if ($reason !== '') {
            $query->whereRaw('LOWER(reason) LIKE ?', ['%'.mb_strtolower($reason).'%']);
        }

        $counts = ReportComplaint::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('admin.reports', [
            'reports' => $query->paginate(15)->withQueryString(),
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'reason' => $reason,
            ],
        ]);
    }

    public function update(Request $request, ReportComplaint $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['open', 'investigating', 'resolved', 'dismissed'])],
            'resolution_notes' => ['nullable', 'string', 'max:1500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $oldValues = $report->only(['status', 'resolution_notes']);

        $isFinal = in_array($validated['status'], ['resolved', 'dismissed'], true);

        $report->update([
            'status' => $validated['status'],
            'reviewed_by' => $actor->id,
            'resolution_notes' => $validated['resolution_notes'] ?? $report->resolution_notes,
            'resolved_at' => $isFinal ? now() : null,
        ]);

        $this->auditLogger->log(
            action: "report.{$validated['status']}",
            auditable: $report,
            oldValues: $oldValues,
            newValues: $report->only(['status', 'resolution_notes']),
            actor: $actor,
            request: $request,
        );

        return back()->with('success', "Report status updated to {$validated['status']}.");
    }
}
