<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Services;

use App\Models\AdCampaign;
use App\Models\AdCreative;
use App\Models\Area;
use App\Models\BuyerRequirement;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Modules\Search\Services\SearchService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class HomePageService
{
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly SearchService $searchService,
    ) {}

    /**
     * Load all public data for the FindMyProperties homepage with scalar Redis caching.
     *
     * @return array{
     *     verifiedCount: int,
     *     totalPublishedCount: int,
     *     verifiedRatio: float,
     *     areas: Collection<int, Area>,
     *     categories: Collection<int, PropertyCategory>,
     *     heroCreative: ?AdCreative,
     *     featuredProperties: Collection<int, Property>,
     *     spotlightRequirement: ?BuyerRequirement
     * }
     */
    public function getHomeData(): array
    {
        $version = $this->searchService->cacheVersion();

        $cachedMeta = Cache::remember("fmp:home:meta:v{$version}", self::CACHE_TTL_SECONDS, function (): array {
            $totalPublishedCount = Property::query()->published()->count();
            $verifiedCount = Property::query()->published()->verified()->count();
            $verifiedOrRajukCount = Property::query()
                ->published()
                ->where(function ($query): void {
                    $query->where('is_direct_owner', true)
                        ->orWhere('is_rajuk_approved', true)
                        ->orWhere('verification_status', 'verified');
                })
                ->count();

            $verifiedRatio = $totalPublishedCount > 0
                ? round(($verifiedOrRajukCount / $totalPublishedCount) * 100, 1)
                : 100.0;

            $activeCampaignIds = AdCampaign::query()->active()->pluck('id');

            $heroCreativeId = AdCreative::query()
                ->where('is_active', true)
                ->whereIn('campaign_id', $activeCampaignIds)
                ->whereHas('placement', fn ($q) => $q->where('key', 'hero_spotlight')->where('is_active', true))
                ->latest()
                ->value('id');

            $featuredIds = Property::query()
                ->published()
                ->orderByDesc('is_featured')
                ->orderByDesc('is_sponsored')
                ->orderByDesc('published_at')
                ->limit(6)
                ->pluck('id')
                ->all();

            $spotlightRequirementId = BuyerRequirement::query()
                ->where('status', 'active')
                ->where('privacy_level', 'anonymized_public')
                ->orderByRaw("CASE WHEN urgency = 'urgent' THEN 0 ELSE 1 END")
                ->latest()
                ->value('id');

            return [
                'verifiedCount' => $verifiedCount,
                'totalPublishedCount' => $totalPublishedCount,
                'verifiedRatio' => $verifiedRatio,
                'heroCreativeId' => $heroCreativeId,
                'featuredIds' => $featuredIds,
                'spotlightRequirementId' => $spotlightRequirementId,
            ];
        });

        $heroCreative = ! empty($cachedMeta['heroCreativeId'])
            ? AdCreative::query()
                ->with([
                    'campaign.organization',
                    'placement',
                    'property' => fn ($q) => $q->with([
                        'category',
                        'area.district.division',
                        'locality',
                        'organization',
                        'media',
                        'attributes',
                    ]),
                ])
                ->find($cachedMeta['heroCreativeId'])
            : null;

        $featuredIds = $cachedMeta['featuredIds'] ?? [];
        if ($featuredIds === []) {
            $featuredProperties = collect();
        } else {
            $orderMap = array_flip($featuredIds);
            $featuredProperties = Property::query()
                ->whereIn('id', $featuredIds)
                ->with([
                    'category',
                    'area.district.division',
                    'locality',
                    'organization',
                    'media',
                    'attributes',
                ])
                ->get()
                ->sortBy(fn (Property $p): int => $orderMap[$p->id] ?? PHP_INT_MAX)
                ->values();
        }

        $spotlightRequirement = ! empty($cachedMeta['spotlightRequirementId'])
            ? BuyerRequirement::query()
                ->with(['area.district', 'category'])
                ->find($cachedMeta['spotlightRequirementId'])
            : null;

        return [
            'verifiedCount' => (int) $cachedMeta['verifiedCount'],
            'totalPublishedCount' => (int) $cachedMeta['totalPublishedCount'],
            'verifiedRatio' => (float) $cachedMeta['verifiedRatio'],
            'areas' => $this->searchService->getFilterAreas(),
            'categories' => $this->searchService->getFilterCategories(),
            'heroCreative' => $heroCreative,
            'featuredProperties' => $featuredProperties,
            'spotlightRequirement' => $spotlightRequirement,
        ];
    }
}
