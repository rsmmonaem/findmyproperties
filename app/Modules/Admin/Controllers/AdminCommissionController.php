<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CommissionAgreement;
use App\Models\CommissionLedger;
use App\Models\User;
use App\Modules\Admin\Requests\ApproveCommissionRequest;
use App\Modules\AuditSecurity\Services\AuditLogger;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminCommissionController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $entryType = $request->string('entry_type')->toString();

        $query = CommissionLedger::query()
            ->with([
                'deal:id,deal_code,transaction_amount,status,property_id',
                'deal.property:id,title,reference_code',
                'agreement:id,agreement_code,agreement_type,rate_or_amount',
                'organization:id,name',
                'agent:id,name,email,phone',
                'approver:id,name',
            ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at');

        if (in_array($status, ['pending', 'approved', 'paid', 'cancelled'], true)) {
            $query->where('status', $status);
        }

        if (in_array($entryType, ['accrual', 'adjustment', 'refund', 'payout'], true)) {
            $query->where('entry_type', $entryType);
        }

        $summary = [
            'pending_amount' => (float) CommissionLedger::query()->where('status', 'pending')->sum('amount'),
            'pending_count' => CommissionLedger::query()->where('status', 'pending')->count(),
            'approved_amount' => (float) CommissionLedger::query()->where('status', 'approved')->sum('amount'),
            'approved_count' => CommissionLedger::query()->where('status', 'approved')->count(),
            'paid_amount' => (float) CommissionLedger::query()->where('status', 'paid')->sum('amount'),
            'active_agreements_count' => CommissionAgreement::query()->where('status', 'active')->count(),
        ];

        return view('admin.commissions', [
            'ledgerEntries' => $query->paginate(15)->withQueryString(),
            'summary' => $summary,
            'filters' => [
                'status' => $status,
                'entry_type' => $entryType,
            ],
        ]);
    }

    public function approve(ApproveCommissionRequest $request, CommissionLedger $ledger): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $action = $validated['action'] ?? 'approve';

        /** @var User $actor */
        $actor = $request->user();
        $oldValues = $ledger->only(['status', 'approved_by', 'approved_at', 'paid_at', 'payout_reference']);

        $newStatus = match ($action) {
            'mark_paid' => 'paid',
            'cancel' => 'cancelled',
            default => 'approved',
        };

        if ($ledger->status === 'paid' && $newStatus !== 'paid') {
            $message = 'Paid commission ledger entries cannot transition backwards; create an adjustment entry instead.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        DB::transaction(function () use ($ledger, $actor, $oldValues, $newStatus, $validated, $request): void {
            $updates = [
                'status' => $newStatus,
            ];

            if (in_array($newStatus, ['approved', 'paid'], true)) {
                $updates['approved_by'] = $ledger->approved_by ?? $actor->id;
                $updates['approved_at'] = $ledger->approved_at ?? now();
            }

            if ($newStatus === 'paid') {
                $updates['paid_at'] = $ledger->paid_at ?? now();
                if (! empty($validated['payout_reference'])) {
                    $updates['payout_reference'] = $validated['payout_reference'];
                }
            }

            if (! empty($validated['notes'])) {
                $updates['notes'] = trim(($ledger->notes ? $ledger->notes."\n" : '')."[Admin {$actor->name}]: ".$validated['notes']);
            }

            $ledger->update($updates);

            $this->auditLogger->log(
                action: "commission_ledger.{$newStatus}",
                auditable: $ledger,
                oldValues: $oldValues,
                newValues: $ledger->only(['status', 'approved_by', 'payout_reference']),
                organizationId: $ledger->organization_id,
                actor: $actor,
                request: $request,
            );
        });

        $ledger->loadMissing(['agent', 'deal']);
        if ($ledger->agent !== null) {
            $this->notifications->sendInApp(
                recipient: $ledger->agent,
                type: 'App\\Notifications\\CommissionStatusUpdatedNotification',
                title: 'Commission '.ucfirst($newStatus).': ৳'.number_format((float) $ledger->amount, 2),
                body: sprintf(
                    'Ledger entry for deal %s is now %s.',
                    $ledger->deal?->deal_code ?? $ledger->deal_id,
                    $newStatus
                ),
                organizationId: $ledger->organization_id,
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'updated',
                'ledger_id' => $ledger->id,
                'commission_status' => $ledger->status,
            ]);
        }

        return back()->with('success', "Commission ledger entry marked as {$newStatus}.");
    }
}
