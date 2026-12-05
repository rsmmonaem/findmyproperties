<?php

namespace App\Modules\NativeAds\Services;

use App\Models\AdCampaign;
use App\Models\AdClick;
use App\Models\AdCreative;
use App\Models\AdImpression;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Property;
use App\Models\User;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NativeAdService
{
    public const DEDUP_WINDOW_MINUTES = 15;

    /**
     * Allowed internal ad types matching database constraint.
     *
     * @var list<string>
     */
    public const AD_TYPES = [
        'featured_property',
        'sponsored_property',
        'promoted_seller',
        'sponsored_agent',
        'buyer_requirement_promo',
    ];

    /**
     * Allowed non-PII targeting keys.
     *
     * @var list<string>
     */
    private const ALLOWED_TARGETING_KEYS = [
        'districts',
        'areas',
        'intents',
        'category_groups',
        'min_price',
        'max_price',
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Create an internal native ad campaign and initial creative pending platform admin approval.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function createCampaign(User $advertiser, array $data): AdCampaign
    {
        $organizationId = $data['organization_id'] ?? null;

        if ($organizationId !== null) {
            $this->authorizeOrganization($advertiser, (string) $organizationId);
        }

        $property = null;
        if (! empty($data['property_id'])) {
            $property = Property::query()->findOrFail((string) $data['property_id']);
            $this->authorizeProperty($advertiser, $property, $organizationId);
            $organizationId ??= $property->organization_id;
        }

        $targeting = $this->sanitizeTargeting(is_array($data['targeting_rules'] ?? null) ? $data['targeting_rules'] : []);
        $defaultDestination = $property !== null ? '/properties/'.$property->slug : '/listings';
        $safeDestination = $this->sanitizeDestinationUrl($data['destination_url'] ?? $defaultDestination);

        return DB::transaction(function () use ($advertiser, $data, $organizationId, $property, $targeting, $safeDestination): AdCampaign {
            $campaign = AdCampaign::create([
                'organization_id' => $organizationId,
                'advertiser_user_id' => $advertiser->id,
                'name' => $data['name'],
                'ad_type' => $data['ad_type'],
                'billing_model' => $data['billing_model'] ?? 'fixed_slot',
                'budget_bdt' => $data['budget_bdt'],
                'spent_bdt' => 0,
                'daily_cap_bdt' => $data['daily_cap_bdt'] ?? null,
                'targeting_rules' => $targeting,
                'frequency_cap_per_user' => (int) ($data['frequency_cap_per_user'] ?? 5),
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'approval_status' => 'pending',
                'status' => 'pending',
            ]);

            $badgeLabel = $data['badge_label'] ?? match ($data['ad_type']) {
                'featured_property' => 'Featured',
                'promoted_seller' => 'Promoted',
                default => 'Sponsored',
            };

            $creative = AdCreative::create([
                'campaign_id' => $campaign->id,
                'placement_id' => $data['placement_id'],
                'property_id' => $property?->id,
                'headline' => $data['headline'],
                'subheadline' => $data['subheadline'] ?? null,
                'badge_label' => $badgeLabel,
                'cta_text' => $data['cta_text'] ?? 'View Details',
                'destination_url' => $safeDestination,
                'is_active' => true,
            ]);

            $this->auditLogger->log(
                action: 'ad_campaign.created',
                auditable: $campaign,
                oldValues: null,
                newValues: [
                    'name' => $campaign->name,
                    'ad_type' => $campaign->ad_type,
                    'budget_bdt' => $campaign->budget_bdt,
                    'creative_id' => $creative->id,
                    'approval_status' => 'pending',
                ],
                organizationId: $organizationId,
                actor: $advertiser,
            );

            return $campaign->load(['creatives.placement', 'creatives.property', 'organization']);
        });
    }

    /**
     * Record a fraud-deduplicated impression within the session/IP window.
     *
     * @return array{recorded: bool, deduplicated: bool, reason: string|null, impressions_count: int}
     */
    public function recordImpression(
        AdCreative $creative,
        ?User $user,
        string $sessionFingerprint,
        string $ipHash,
        ?string $pagePath = null,
    ): array {
        $creative->loadMissing('campaign');
        $campaign = $creative->campaign;

        if (! $this->isCreativeDeliverable($creative, $campaign)) {
            return [
                'recorded' => false,
                'deduplicated' => false,
                'reason' => 'campaign_inactive_or_unapproved',
                'impressions_count' => (int) $creative->impressions_count,
            ];
        }

        $windowStart = now()->subMinutes(self::DEDUP_WINDOW_MINUTES);

        $alreadySeen = AdImpression::query()
            ->where('creative_id', $creative->id)
            ->where('created_at', '>=', $windowStart)
            ->where(function ($query) use ($sessionFingerprint, $ipHash): void {
                $query->where('session_fingerprint', $sessionFingerprint)
                    ->orWhere('ip_hash', $ipHash);
            })
            ->exists();

        if ($alreadySeen) {
            return [
                'recorded' => false,
                'deduplicated' => true,
                'reason' => 'dedup_window_active',
                'impressions_count' => (int) $creative->impressions_count,
            ];
        }

        DB::transaction(function () use ($creative, $campaign, $user, $sessionFingerprint, $ipHash, $pagePath): void {
            AdImpression::create([
                'campaign_id' => $campaign->id,
                'creative_id' => $creative->id,
                'placement_id' => $creative->placement_id,
                'user_id' => $user?->id,
                'session_fingerprint' => $sessionFingerprint,
                'ip_hash' => $ipHash,
                'page_path' => $pagePath !== null ? mb_substr($pagePath, 0, 255) : null,
                'created_at' => now(),
            ]);

            AdCreative::query()->whereKey($creative->id)->increment('impressions_count');

            if ($campaign->billing_model === 'cpm') {
                $increment = 0.50;
                $newSpent = min((float) $campaign->budget_bdt, (float) $campaign->spent_bdt + $increment);
                $campaign->update(['spent_bdt' => $newSpent]);
            }
        });

        $creative->refresh();

        return [
            'recorded' => true,
            'deduplicated' => false,
            'reason' => null,
            'impressions_count' => (int) $creative->impressions_count,
        ];
    }

    /**
     * Record a fraud-deduplicated click and return a safe internal redirect path.
     *
     * @return array{recorded: bool, deduplicated: bool, destination_url: string, clicks_count: int}
     */
    public function recordClick(
        AdCreative $creative,
        ?User $user,
        string $sessionFingerprint,
        string $ipHash,
        ?string $referrerPath = null,
    ): array {
        $creative->loadMissing(['campaign', 'property:id,slug']);
        $campaign = $creative->campaign;

        $fallbackUrl = $creative->property !== null ? '/properties/'.$creative->property->slug : '/';
        $destination = $this->sanitizeDestinationUrl($creative->destination_url ?: $fallbackUrl);

        if (! $this->isCreativeDeliverable($creative, $campaign)) {
            return [
                'recorded' => false,
                'deduplicated' => false,
                'destination_url' => $destination,
                'clicks_count' => (int) $creative->clicks_count,
            ];
        }

        $windowStart = now()->subMinutes(self::DEDUP_WINDOW_MINUTES);

        $alreadyClicked = AdClick::query()
            ->where('creative_id', $creative->id)
            ->where('created_at', '>=', $windowStart)
            ->where(function ($query) use ($sessionFingerprint, $ipHash): void {
                $query->where('session_fingerprint', $sessionFingerprint)
                    ->orWhere('ip_hash', $ipHash);
            })
            ->exists();

        if ($alreadyClicked) {
            return [
                'recorded' => false,
                'deduplicated' => true,
                'destination_url' => $destination,
                'clicks_count' => (int) $creative->clicks_count,
            ];
        }

        DB::transaction(function () use ($creative, $campaign, $user, $sessionFingerprint, $ipHash, $referrerPath): void {
            AdClick::create([
                'campaign_id' => $campaign->id,
                'creative_id' => $creative->id,
                'placement_id' => $creative->placement_id,
                'user_id' => $user?->id,
                'session_fingerprint' => $sessionFingerprint,
                'ip_hash' => $ipHash,
                'referrer_path' => $referrerPath !== null ? mb_substr($referrerPath, 0, 255) : null,
                'created_at' => now(),
            ]);

            AdCreative::query()->whereKey($creative->id)->increment('clicks_count');

            if ($campaign->billing_model === 'cpc') {
                $cpcCost = 25.00;
                $newSpent = min((float) $campaign->budget_bdt, (float) $campaign->spent_bdt + $cpcCost);
                $campaign->update(['spent_bdt' => $newSpent]);
            }
        });

        $creative->refresh();

        return [
            'recorded' => true,
            'deduplicated' => false,
            'destination_url' => $destination,
            'clicks_count' => (int) $creative->clicks_count,
        ];
    }

    /**
     * Retrieve eligible active internal creatives for a named placement slot.
     *
     * @param  array<string, mixed>  $context
     * @return Collection<int, AdCreative>
     */
    public function eligibleCreativesForPlacement(
        string $placementKey,
        array $context = [],
        int $limit = 3,
        ?string $sessionFingerprint = null,
    ): Collection {
        $creatives = AdCreative::query()
            ->with(['campaign:id,name,ad_type,targeting_rules,frequency_cap_per_user,budget_bdt,spent_bdt,starts_at,ends_at,approval_status,status', 'placement:id,key,name,max_slots', 'property:id,slug,title,asking_price,area_id,intent'])
            ->where('is_active', true)
            ->whereHas('placement', fn ($q) => $q->where('key', $placementKey)->where('is_active', true))
            ->whereHas('campaign', function ($q): void {
                $q->active()->whereColumn('spent_bdt', '<', 'budget_bdt');
            })
            ->get();

        return $creatives
            ->filter(function (AdCreative $creative) use ($context, $sessionFingerprint): bool {
                $campaign = $creative->campaign;
                if ($campaign === null) {
                    return false;
                }

                if ($sessionFingerprint !== null && $campaign->frequency_cap_per_user > 0) {
                    $recentCount = AdImpression::query()
                        ->where('campaign_id', $campaign->id)
                        ->where('session_fingerprint', $sessionFingerprint)
                        ->where('created_at', '>=', now()->subDay())
                        ->count();

                    if ($recentCount >= $campaign->frequency_cap_per_user) {
                        return false;
                    }
                }

                $rules = is_array($campaign->targeting_rules) ? $campaign->targeting_rules : [];
                if (! empty($rules['intents']) && ! empty($context['intent']) && ! in_array($context['intent'], $rules['intents'], true)) {
                    return false;
                }

                if (! empty($rules['areas']) && ! empty($context['area_slug']) && ! in_array($context['area_slug'], $rules['areas'], true)) {
                    return false;
                }

                return true;
            })
            ->take($limit)
            ->values();
    }

    /**
     * Compute privacy-preserving session & IP fingerprints for deduplication.
     *
     * @return array{0: string, 1: string}
     */
    public function fingerprint(Request $request): array
    {
        $sessionPart = $request->hasSession() ? $request->session()->getId() : '';
        $ip = (string) ($request->ip() ?? '0.0.0.0');
        $ua = mb_substr((string) $request->userAgent(), 0, 120);

        $sessionFingerprint = hash('sha256', $sessionPart.'|'.$ip.'|'.$ua);
        $ipHash = hash('sha256', $ip);

        return [$sessionFingerprint, $ipHash];
    }

    public function sanitizeDestinationUrl(?string $url): string
    {
        $candidate = trim((string) $url);
        if ($candidate === '') {
            return '/';
        }

        if (str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//')) {
            return $candidate;
        }

        $parsed = parse_url($candidate);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));

        if (in_array($scheme, ['http', 'https'], true) && isset($parsed['host']) && $appHost !== null && strcasecmp($parsed['host'], $appHost) === 0) {
            $path = $parsed['path'] ?? '/';
            $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';

            return $path.$query;
        }

        return '/';
    }

    private function isCreativeDeliverable(AdCreative $creative, ?AdCampaign $campaign): bool
    {
        if (! $creative->is_active || $campaign === null) {
            return false;
        }

        if ($campaign->approval_status !== 'approved' || $campaign->status !== 'active') {
            return false;
        }

        if ($campaign->starts_at !== null && $campaign->starts_at->isFuture()) {
            return false;
        }

        if ($campaign->ends_at !== null && $campaign->ends_at->isPast()) {
            return false;
        }

        return (float) $campaign->spent_bdt < (float) $campaign->budget_bdt;
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function sanitizeTargeting(array $rules): array
    {
        $clean = [];

        foreach (self::ALLOWED_TARGETING_KEYS as $key) {
            if (array_key_exists($key, $rules) && $rules[$key] !== null && $rules[$key] !== '') {
                $clean[$key] = $rules[$key];
            }
        }

        return $clean;
    }

    /**
     * @throws AuthorizationException
     */
    private function authorizeOrganization(User $user, string $organizationId): void
    {
        if ($user->is_platform_admin === true) {
            return;
        }

        $isOwner = Organization::query()
            ->where('id', $organizationId)
            ->where('owner_user_id', $user->id)
            ->exists();

        if ($isOwner) {
            return;
        }

        $isMember = OrganizationMember::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();

        if (! $isMember) {
            throw new AuthorizationException('You are not authorized to run native ad campaigns for this organization.');
        }
    }

    /**
     * @throws AuthorizationException
     */
    private function authorizeProperty(User $user, Property $property, ?string $organizationId): void
    {
        if ($user->is_platform_admin === true) {
            return;
        }

        if ($organizationId !== null && (string) $property->organization_id !== $organizationId) {
            throw new AuthorizationException('Selected property does not belong to the chosen organization.');
        }

        if ((string) $property->created_by_user_id === (string) $user->id) {
            return;
        }

        $this->authorizeOrganization($user, (string) $property->organization_id);
    }
}
