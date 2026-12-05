<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Modules\AuditSecurity\Services\AuditLogger;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrganizationController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $type = $request->string('type')->toString();
        $verification = $request->string('verification_status')->toString();
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $query = Organization::query()
            ->with(['owner:id,name,email,phone', 'verifier:id,name'])
            ->withCount(['members', 'properties', 'leads'])
            ->orderByDesc('created_at');

        if (in_array($type, ['individual', 'agency', 'developer'], true)) {
            $query->where('type', $type);
        }

        if (in_array($verification, ['pending', 'verified', 'rejected'], true)) {
            $query->where('verification_status', $verification);
        }

        if (in_array($status, ['active', 'suspended'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(slug) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(trade_license_number, \'\')) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(rehab_membership_number, \'\')) LIKE ?', [$needle]);
            });
        }

        return view('admin.organizations', [
            'organizations' => $query->paginate(15)->withQueryString(),
            'filters' => [
                'type' => $type,
                'verification_status' => $verification,
                'status' => $status,
                'q' => $search,
            ],
        ]);
    }

    public function updateStatus(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['nullable', 'string', Rule::in(['pending', 'verified', 'rejected'])],
            'status' => ['nullable', 'string', Rule::in(['active', 'suspended'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $oldValues = $organization->only(['verification_status', 'status']);

        $updates = [];
        if (! empty($validated['verification_status'])) {
            $updates['verification_status'] = $validated['verification_status'];
            if ($validated['verification_status'] === 'verified') {
                $updates['verified_by'] = $actor->id;
                $updates['verified_at'] = now();
            }
        }

        if (! empty($validated['status'])) {
            $updates['status'] = $validated['status'];
        }

        if ($updates !== []) {
            $organization->update($updates);

            $this->auditLogger->log(
                action: 'organization.governance.updated',
                auditable: $organization,
                oldValues: $oldValues,
                newValues: array_merge($updates, ['notes' => $validated['notes'] ?? null]),
                organizationId: $organization->id,
                actor: $actor,
                request: $request,
            );

            $organization->loadMissing('owner');
            if ($organization->owner !== null) {
                $this->notifications->sendInApp(
                    recipient: $organization->owner,
                    type: 'App\\Notifications\\OrganizationStatusUpdatedNotification',
                    title: "Organization Update: {$organization->name}",
                    body: sprintf(
                        'Verification: %s • Account status: %s.',
                        $organization->verification_status,
                        $organization->status
                    ),
                    organizationId: $organization->id,
                );
            }
        }

        return back()->with('success', "Organization \"{$organization->name}\" updated.");
    }
}
