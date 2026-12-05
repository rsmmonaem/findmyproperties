<?php

namespace App\Modules\NativeAds\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdCampaign;
use App\Models\AdPlacement;
use App\Models\Organization;
use App\Models\Property;
use App\Models\User;
use App\Modules\AuditSecurity\Services\AuditLogger;
use App\Modules\NativeAds\Requests\StoreAdCampaignRequest;
use App\Modules\NativeAds\Services\NativeAdService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdvertiserCampaignController extends Controller
{
    public function __construct(
        private readonly NativeAdService $nativeAds,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $orgIds = Organization::query()
            ->where('owner_user_id', $user->id)
            ->orWhereHas('members', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))
            ->pluck('id');

        $campaignsQuery = AdCampaign::query()
            ->with([
                'organization:id,name',
                'creatives.placement:id,key,name,ad_type',
                'creatives.property:id,title,reference_code,slug',
            ])
            ->withSum('creatives', 'impressions_count')
            ->withSum('creatives', 'clicks_count')
            ->orderByDesc('created_at');

        if ($user->is_platform_admin !== true) {
            $campaignsQuery->where(function ($q) use ($user, $orgIds): void {
                $q->where('advertiser_user_id', $user->id);
                if ($orgIds->isNotEmpty()) {
                    $q->orWhereIn('organization_id', $orgIds);
                }
            });
        }

        $campaigns = $campaignsQuery->paginate(12)->withQueryString();

        $placements = AdPlacement::query()
            ->where('is_active', true)
            ->orderByDesc('daily_base_price_bdt')
            ->get();

        $organizations = Organization::query()
            ->when($user->is_platform_admin !== true, fn ($q) => $q->whereIn('id', $orgIds))
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $properties = Property::query()
            ->when($user->is_platform_admin !== true, function ($q) use ($user, $orgIds): void {
                $q->where('created_by_user_id', $user->id);
                if ($orgIds->isNotEmpty()) {
                    $q->orWhereIn('organization_id', $orgIds);
                }
            })
            ->whereIn('status', ['published', 'pending_review', 'draft'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id', 'title', 'reference_code', 'slug', 'organization_id']);

        if ($request->expectsJson()) {
            return response()->json([
                'campaigns' => $campaigns,
                'placements' => $placements,
            ]);
        }

        return view('ads.campaigns', [
            'campaigns' => $campaigns,
            'placements' => $placements,
            'organizations' => $organizations,
            'properties' => $properties,
            'adTypes' => NativeAdService::AD_TYPES,
        ]);
    }

    public function store(StoreAdCampaignRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $campaign = $this->nativeAds->createCampaign($user, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'created',
                'campaign' => $campaign,
            ], 201);
        }

        return redirect()
            ->route('ads.campaigns.index')
            ->with('success', "Campaign \"{$campaign->name}\" submitted for platform admin approval.");
    }

    /**
     * Allow an advertiser to pause or resume their own approved campaign.
     *
     * @throws AuthorizationException
     */
    public function toggle(Request $request, AdCampaign $campaign): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $canManage = $user->is_platform_admin === true || (string) $campaign->advertiser_user_id === (string) $user->id;
        if (! $canManage && $campaign->organization_id !== null) {
            $canManage = Organization::query()
                ->where('id', $campaign->organization_id)
                ->where('owner_user_id', $user->id)
                ->exists();
        }

        if (! $canManage) {
            throw new AuthorizationException('You cannot modify another advertiser\'s campaign.');
        }

        if ($campaign->approval_status !== 'approved') {
            $message = 'Only approved campaigns can be paused or resumed.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        $oldStatus = $campaign->status;
        $newStatus = $oldStatus === 'active' ? 'paused' : 'active';
        $campaign->update(['status' => $newStatus]);

        $this->auditLogger->log(
            action: 'ad_campaign.toggled',
            auditable: $campaign,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            organizationId: $campaign->organization_id,
            actor: $user,
            request: $request,
        );

        if ($request->expectsJson()) {
            return response()->json(['status' => $newStatus, 'campaign_id' => $campaign->id]);
        }

        return back()->with('success', "Campaign status updated to {$newStatus}.");
    }
}
