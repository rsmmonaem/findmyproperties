<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AgentProfile;
use App\Models\User;
use App\Models\UserVerification;
use App\Modules\Admin\Requests\UpdateVerificationRequest;
use App\Modules\AuditSecurity\Services\AuditLogger;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminVerificationController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $persona = $request->string('persona')->toString();
        $search = trim($request->string('q')->toString());

        $query = UserVerification::query()
            ->with([
                'user:id,name,email,phone,signup_persona,active_persona,status',
                'reviewer:id,name',
            ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        if (in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $query->where('status', $status);
        }

        if (in_array($persona, ['buyer', 'seller', 'agent'], true)) {
            $query->where('persona', $persona);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(document_type) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(document_number_masked, \'\')) LIKE ?', [$needle])
                    ->orWhereHas('user', function ($uq) use ($needle): void {
                        $uq->whereRaw('LOWER(name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$needle]);
                    });
            });
        }

        $counts = UserVerification::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('admin.verifications', [
            'verifications' => $query->paginate(15)->withQueryString(),
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'persona' => $persona,
                'q' => $search,
            ],
        ]);
    }

    public function update(UpdateVerificationRequest $request, UserVerification $verification): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $newStatus = $validated['status'] ?? match ($validated['action'] ?? null) {
            'approve' => 'verified',
            'reject' => 'rejected',
            default => 'verified',
        };
        $reason = trim((string) ($validated['rejection_reason'] ?? ''));

        /** @var User $actor */
        $actor = $request->user();
        $oldStatus = $verification->status;

        DB::transaction(function () use ($verification, $actor, $oldStatus, $newStatus, $reason, $request): void {
            $verification->update([
                'status' => $newStatus,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'rejection_reason' => $newStatus === 'rejected' ? ($reason !== '' ? $reason : 'Document could not be verified.') : null,
            ]);

            if ($verification->persona === 'agent') {
                AgentProfile::query()
                    ->where('user_id', $verification->user_id)
                    ->update(['verification_status' => $newStatus]);
            }

            $this->auditLogger->log(
                action: "verification.{$newStatus}",
                auditable: $verification,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $newStatus,
                    'persona' => $verification->persona,
                    'document_type' => $verification->document_type,
                    'rejection_reason' => $verification->rejection_reason,
                ],
                actor: $actor,
                request: $request,
            );
        });

        $verification->loadMissing('user');
        if ($verification->user !== null) {
            $this->notifications->sendInApp(
                recipient: $verification->user,
                type: 'App\\Notifications\\KycVerificationUpdatedNotification',
                title: 'KYC Verification '.ucfirst($newStatus),
                body: $newStatus === 'verified'
                    ? "Your {$verification->document_type} verification for {$verification->persona} persona has been approved."
                    : "Your {$verification->document_type} verification was rejected: ".($verification->rejection_reason ?? 'Please re-submit clear documents.'),
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'updated',
                'verification_id' => $verification->id,
                'verification_status' => $verification->status,
            ]);
        }

        return back()->with('success', "KYC verification marked as {$newStatus}.");
    }
}
