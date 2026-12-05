<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ListingStatusHistory;
use App\Models\Property;
use App\Models\User;
use App\Modules\Admin\Requests\ModerateListingRequest;
use App\Modules\AuditSecurity\Services\AuditLogger;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminListingModerationController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $verification = $request->string('verification_status')->toString();
        $intent = $request->string('intent')->toString();
        $search = trim($request->string('q')->toString());

        $query = Property::query()
            ->with([
                'organization:id,name,type,verification_status',
                'creator:id,name,email,phone',
                'category:id,name_en,group_type',
                'area:id,name_en,district_id',
                'area.district:id,name_en',
                'media:id,property_id,path,is_primary,media_type',
                'statusHistory' => fn ($q) => $q->with('actor:id,name')->limit(5),
            ])
            ->withCount(['documents', 'leads'])
            ->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 WHEN status = 'draft' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($verification !== '') {
            $query->where('verification_status', $verification);
        }

        if ($intent !== '') {
            $query->where('intent', $intent);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(title) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(reference_code) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(slug) LIKE ?', [$needle]);
            });
        }

        $statusCounts = Property::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('admin.listings', [
            'properties' => $query->paginate(15)->withQueryString(),
            'statusCounts' => $statusCounts,
            'filters' => [
                'status' => $status,
                'verification_status' => $verification,
                'intent' => $intent,
                'q' => $search,
            ],
        ]);
    }

    public function moderate(ModerateListingRequest $request, Property $property): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $action = $validated['action'];
        $reason = trim((string) ($validated['reason'] ?? ''));

        /** @var User $actor */
        $actor = $request->user();
        $oldStatus = $property->status;
        $oldVerification = $property->verification_status;

        $newStatus = match ($action) {
            'approve' => 'published',
            'reject' => 'rejected',
            'pause' => 'paused',
            'archive' => 'archived',
            'verify' => $property->status === 'pending_review' ? 'published' : $property->status,
        };

        $newVerification = $validated['verification_status'] ?? match ($action) {
            'approve', 'verify' => 'verified',
            'reject' => 'rejected',
            default => $property->verification_status,
        };

        DB::transaction(function () use ($property, $actor, $action, $reason, $oldStatus, $oldVerification, $newStatus, $newVerification, $validated, $request): void {
            $updates = [
                'status' => $newStatus,
                'verification_status' => $newVerification,
            ];

            if ($newStatus === 'published' && $property->published_at === null) {
                $updates['published_at'] = now();
            }

            if (array_key_exists('is_featured', $validated) && $validated['is_featured'] !== null) {
                $updates['is_featured'] = (bool) $validated['is_featured'];
            }

            $property->update($updates);

            ListingStatusHistory::create([
                'property_id' => $property->id,
                'actor_user_id' => $actor->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'reason' => $reason !== '' ? $reason : "Listing {$action} by platform moderator.",
                'metadata' => [
                    'moderation_action' => $action,
                    'verification_from' => $oldVerification,
                    'verification_to' => $newVerification,
                ],
                'created_at' => now(),
            ]);

            $this->auditLogger->log(
                action: "listing.moderated.{$action}",
                auditable: $property,
                oldValues: [
                    'status' => $oldStatus,
                    'verification_status' => $oldVerification,
                ],
                newValues: [
                    'status' => $newStatus,
                    'verification_status' => $newVerification,
                    'reason' => $reason !== '' ? $reason : null,
                ],
                organizationId: $property->organization_id,
                actor: $actor,
                request: $request,
            );
        });

        $property->loadMissing('creator');
        if ($property->creator !== null && (string) $property->creator->id !== (string) $actor->id) {
            $this->notifications->sendInApp(
                recipient: $property->creator,
                type: 'App\\Notifications\\ListingModerationNotification',
                title: "Listing {$property->reference_code}: ".ucfirst(str_replace('_', ' ', $newStatus)),
                body: $reason !== '' ? $reason : "Your listing \"{$property->title}\" has been marked as {$newStatus}.",
                actionUrl: '/properties/'.$property->slug,
                organizationId: $property->organization_id,
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'updated',
                'property_id' => $property->id,
                'listing_status' => $property->status,
                'verification_status' => $property->verification_status,
            ]);
        }

        return back()->with('success', "Listing {$property->reference_code} updated to {$newStatus}.");
    }
}
