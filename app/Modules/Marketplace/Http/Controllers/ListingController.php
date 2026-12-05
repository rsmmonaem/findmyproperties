<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdCampaign;
use App\Models\AdCreative;
use App\Models\AnalyticsEvent;
use App\Models\BuyerRequirement;
use App\Models\Property;
use App\Modules\Marketplace\Services\PropertyDetailService;
use App\Modules\SavedAlerts\Services\SavedPropertyService;
use App\Modules\Search\Data\PropertySearchCriteria;
use App\Modules\Search\Http\Requests\PropertySearchRequest;
use App\Modules\Search\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __construct(
        private readonly SearchService $searchService,
        private readonly PropertyDetailService $detailService,
        private readonly SavedPropertyService $savedPropertyService,
    ) {}

    public function index(PropertySearchRequest $request): View|JsonResponse
    {
        $criteria = PropertySearchCriteria::fromRequest($request);
        $properties = $this->searchService->search($criteria);
        $modeCounts = $this->searchService->getModeCounts();
        $areas = $this->searchService->getFilterAreas();
        $categories = $this->searchService->getFilterCategories();
        $activePills = $this->searchService->buildActivePills($criteria, $areas, $categories);

        $user = $request->user();
        $savedPropertyIds = $this->savedPropertyService->getSavedPropertyIds($user);
        $userSavedCount = $this->savedPropertyService->getSavedCount($user);

        $version = $this->searchService->cacheVersion();
        $spotlightId = Cache::remember("fmp:listings:req_spotlight_id:v{$version}", 300, function (): ?string {
            return BuyerRequirement::query()
                ->where('status', 'active')
                ->where('privacy_level', 'anonymized_public')
                ->orderByRaw("CASE WHEN urgency = 'urgent' THEN 0 ELSE 1 END")
                ->latest()
                ->value('id');
        });
        $spotlightRequirement = $spotlightId
            ? BuyerRequirement::query()->with(['area.district', 'category'])->find($spotlightId)
            : null;

        $topAdId = Cache::remember("fmp:listings:top_ad_id:v{$version}", 180, function (): ?string {
            $activeCampaignIds = AdCampaign::query()->active()->pluck('id');

            return AdCreative::query()
                ->where('is_active', true)
                ->whereIn('campaign_id', $activeCampaignIds)
                ->whereHas('placement', fn ($q) => $q->where('key', 'search_feed_top')->where('is_active', true))
                ->latest()
                ->value('id');
        });
        $sponsoredTopCreative = $topAdId
            ? AdCreative::query()
                ->with(['campaign.organization', 'property.area.district', 'property.media', 'property.category'])
                ->find($topAdId)
            : null;

        if ($criteria->activeFilterCount() > 0) {
            AnalyticsEvent::create([
                'user_id' => $user?->id,
                'session_id' => session()->getId() ?: null,
                'event_name' => 'property_search',
                'active_persona' => $user?->active_persona,
                'route_name' => 'listings.index',
                'properties' => [
                    'intent' => $criteria->intent,
                    'category' => $criteria->categorySlugs[0] ?? null,
                    'location_slug' => $criteria->areaSlugs[0] ?? null,
                    'min_price' => $criteria->minPrice,
                    'max_price' => $criteria->maxPrice,
                    'results_count' => $properties->total(),
                ],
                'created_at' => now(),
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'data' => $properties->items(),
                'meta' => [
                    'total' => $properties->total(),
                    'current_page' => $properties->currentPage(),
                    'last_page' => $properties->lastPage(),
                    'mode_counts' => $modeCounts,
                ],
            ]);
        }

        $breadcrumbJsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => route('home'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Verified Properties',
                    'item' => route('listings.index'),
                ],
            ],
        ];

        $isFilteredMultiParam = $criteria->activeFilterCount() > 1 || $request->hasAny(['min_price', 'max_price', 'sort', 'page', 'beds', 'min_size', 'max_size']);

        return view('listings.index', [
            'properties' => $properties,
            'criteria' => $criteria,
            'modeCounts' => $modeCounts,
            'areas' => $areas,
            'categories' => $categories,
            'activePills' => $activePills,
            'savedPropertyIds' => $savedPropertyIds,
            'userSavedCount' => $userSavedCount,
            'spotlightRequirement' => $spotlightRequirement,
            'sponsoredTopCreative' => $sponsoredTopCreative,
            'breadcrumbJsonLd' => $breadcrumbJsonLd,
            'isNoIndex' => $isFilteredMultiParam,
        ]);
    }

    public function show(Request $request, Property $property): View
    {
        $loadedProperty = $this->detailService->loadPublishedBySlug($property->slug);
        $user = $request->user();

        $this->detailService->recordView($loadedProperty, $user);

        $similarProperties = $this->detailService->getSimilarProperties($loadedProperty);
        $sidebarAds = $this->detailService->getSidebarNativeAds($loadedProperty);
        $savedPropertyIds = $this->savedPropertyService->getSavedPropertyIds($user);
        $userSavedCount = $this->savedPropertyService->getSavedCount($user);

        return view('listings.show', [
            'property' => $loadedProperty,
            'similarProperties' => $similarProperties,
            'sidebarAds' => $sidebarAds,
            'isSaved' => in_array($loadedProperty->id, $savedPropertyIds, true),
            'savedPropertyIds' => $savedPropertyIds,
            'userSavedCount' => $userSavedCount,
            'listingJsonLd' => $this->detailService->buildRealEstateListingJsonLd($loadedProperty),
            'breadcrumbJsonLd' => $this->detailService->buildBreadcrumbJsonLd($loadedProperty),
        ]);
    }
}
