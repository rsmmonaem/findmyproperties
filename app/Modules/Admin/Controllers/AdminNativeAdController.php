<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdCampaign;
use App\Models\User;
use App\Modules\Admin\Requests\UpdateAdCampaignStatusRequest;
use App\Modules\AuditSecurity\Services\AuditLogger;
use App\Modules\NativeAds\Services\NativeAdService;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminNativeAdController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $approval = $request->string('approval_status')->toString();
        $status = $request->string('status')->toString();
        $adType = $request->string('ad_type')->toString();
        $search = trim($request->string('q')->toString());

        $query = AdCampaign::query()
            ->with([
                'organization:id,name,type',
                'advertiser:id,name,email',
                'approver:id,name',
                'creatives.placement:id,key,name',
                'creatives.property:id,title,reference_code,slug',
            ])
            ->withSum('creatives', 'impressions_count')
            ->withSum('creatives', 'clicks_count')
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        if (in_array($approval, ['pending', 'approved', 'rejected'], true)) {
            $query->where('approval_status', $approval);
        }

        if (in_array($status, ['draft', 'pending', 'active', 'paused', 'completed', 'rejected'], true)) {
            $query->where('status', $status);
        }

        if (in_array($adType, NativeAdService::AD_TYPES, true)) {
            $query->where('ad_type', $adType);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->whereRaw('LOWER(name) LIKE ?', [$needle]);
        }

        $counts = AdCampaign::query()
            ->select('approval_status', DB::raw('COUNT(*) as total'))
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status')
            ->all();

        return view('admin.ads', [
            'campaigns' => $query->paginate(15)->withQueryString(),
            'counts' => $counts,
            'adTypes' => NativeAdService::AD_TYPES,
            'filters' => [
                'approval_status' => $approval,
                'status' => $status,
                'ad_type' => $adType,
                'q' => $search,
            ],
        ]);
    }

    public function updateStatus(UpdateAdCampaignStatusRequest $request, AdCampaign $campaign): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $action = $validated['action'];

        /** @var User $actor */
        $actor = $request->user();
        $oldValues = $campaign->only(['approval_status', 'status']);

        $updates = match ($action) {
            'approve' => [
                'approval_status' => 'approved',
                'status' => 'active',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ],
            'reject' => [
                'approval_status' => 'rejected',
                'status' => 'rejected',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ],
            'pause' => [
                'status' => 'paused',
            ],
            'resume' => [
                'status' => $campaign->approval_status === 'approved' ? 'active' : $campaign->status,
            ],
        };

        $campaign->update($updates);

        $this->auditLogger->log(
            action: "ad_campaign.{$action}",
            auditable: $campaign,
            oldValues: $oldValues,
            newValues: array_merge($updates, ['notes' => $validated['notes'] ?? null]),
            organizationId: $campaign->organization_id,
            actor: $actor,
            request: $request,
        );

        $campaign->loadMissing('advertiser');
        if ($campaign->advertiser !== null && (string) $campaign->advertiser->id !== (string) $actor->id) {
            $this->notifications->sendInApp(
                recipient: $campaign->advertiser,
                type: 'App\\Notifications\\NativeAdCampaignStatusNotification',
                title: "Native Ad Campaign: {$campaign->name}",
                body: "Your native ad campaign status is now {$campaign->status} ({$campaign->approval_status}).",
                actionUrl: '/ads/campaigns',
                organizationId: $campaign->organization_id,
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'updated',
                'campaign_id' => $campaign->id,
                'approval_status' => $campaign->approval_status,
                'campaign_status' => $campaign->status,
            ]);
        }

        return back()->with('success', "Campaign \"{$campaign->name}\" updated ({$campaign->approval_status} / {$campaign->status}).");
    }
}
