<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Services;

use App\Models\AdCampaign;
use App\Models\AdCreative;
use App\Models\AnalyticsEvent;
use App\Models\Property;
use App\Models\User;
use App\Modules\Marketplace\Support\PriceFormatter;
use App\Modules\Search\Services\SearchService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class PropertyDetailService
{
    public function __construct(
        private readonly SearchService $searchService,
    ) {}

    public function loadPublishedBySlug(string $slug): Property
    {
        return Property::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'category',
                'area.district.division',
                'area.upazila.district.division',
                'locality',
                'location.division',
                'location.district',
                'location.upazila',
                'location.area',
                'location.locality',
                'organization',
                'creator.profile',
                'media',
                'attributes',
            ])
            ->firstOrFail();
    }

    public function recordView(Property $property, ?User $viewer): void
    {
        $sessionKey = 'fmp_viewed_'.$property->id;
        if (! session()->has($sessionKey)) {
            $property->increment('views_count');
            session()->put($sessionKey, true);
        }

        AnalyticsEvent::create([
            'user_id' => $viewer?->id,
            'session_id' => session()->getId() ?: null,
            'event_name' => 'property_view',
            'active_persona' => $viewer?->active_persona,
            'route_name' => 'listings.show',
            'division_slug' => $property->area?->district?->division?->slug,
            'district_slug' => $property->area?->district?->slug,
            'properties' => [
                'property_id' => $property->id,
                'category' => $property->category?->slug,
                'intent' => $property->intent,
                'area' => $property->area?->slug,
                'price_bdt' => $property->asking_price,
                'is_verified' => $property->verification_status === 'verified',
            ],
            'created_at' => now(),
        ]);
    }

    /**
     * @return Collection<int, Property>
     */
    public function getSimilarProperties(Property $property, int $limit = 3): Collection
    {
        $version = $this->searchService->cacheVersion();

        $ids = Cache::remember(
            "fmp:property:{$property->id}:similar_ids:v{$version}",
            300,
            function () use ($property, $limit): array {
                return Property::query()
                    ->published()
                    ->where('id', '!=', $property->id)
                    ->where('intent', $property->intent)
                    ->where(function ($query) use ($property): void {
                        $query->where('area_id', $property->area_id)
                            ->orWhere('category_id', $property->category_id);
                    })
                    ->orderByRaw('CASE WHEN area_id = ? THEN 0 ELSE 1 END', [$property->area_id])
                    ->orderByDesc('is_featured')
                    ->orderByDesc('published_at')
                    ->limit($limit)
                    ->pluck('id')
                    ->all();
            }
        );

        if ($ids === []) {
            return collect();
        }

        $orderMap = array_flip($ids);

        return Property::query()
            ->whereIn('id', $ids)
            ->with(['category', 'area.district', 'locality', 'organization', 'media', 'attributes'])
            ->get()
            ->sortBy(fn (Property $p): int => $orderMap[$p->id] ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * Fetch clearly labelled native ad creatives for the property detail sidebar.
     *
     * @return Collection<int, AdCreative>
     */
    public function getSidebarNativeAds(Property $property, int $limit = 3): Collection
    {
        $version = $this->searchService->cacheVersion();

        $ids = Cache::remember(
            "fmp:ads:detail_sidebar_ids:{$property->id}:v{$version}",
            180,
            function () use ($property, $limit): array {
                $activeCampaignIds = AdCampaign::query()->active()->pluck('id');

                return AdCreative::query()
                    ->where('is_active', true)
                    ->whereIn('campaign_id', $activeCampaignIds)
                    ->where(function ($q) use ($property): void {
                        $q->whereNull('property_id')
                            ->orWhere('property_id', '!=', $property->id);
                    })
                    ->whereHas('placement', fn ($q) => $q->whereIn('key', ['detail_sidebar', 'search_feed_top'])->where('is_active', true))
                    ->limit($limit)
                    ->pluck('id')
                    ->all();
            }
        );

        if ($ids === []) {
            return collect();
        }

        return AdCreative::query()
            ->whereIn('id', $ids)
            ->with([
                'campaign.organization',
                'placement',
                'property' => fn ($q) => $q->with(['area.district', 'media', 'category']),
            ])
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildRealEstateListingJsonLd(Property $property): array
    {
        $primaryImg = PriceFormatter::primaryImageUrl($property);
        $areaName = $property->area?->name_en ?? 'Dhaka';
        $districtName = $property->area?->district?->name_en ?? 'Dhaka';

        return [
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => $property->title,
            'description' => $property->description ?: $property->title,
            'url' => route('listings.show', $property),
            'datePosted' => $property->published_at?->toIso8601String() ?? $property->created_at?->toIso8601String(),
            'image' => [$primaryImg],
            'offers' => [
                '@type' => 'Offer',
                'price' => $property->asking_price,
                'priceCurrency' => $property->currency ?: 'BDT',
                'availability' => 'https://schema.org/InStock',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => $property->organization?->name ?? 'FindMyProperties Verified Seller',
                ],
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $property->address ?: $areaName,
                'addressLocality' => $areaName,
                'addressRegion' => $districtName,
                'addressCountry' => 'BD',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildBreadcrumbJsonLd(Property $property): array
    {
        $items = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Home',
                'item' => route('home'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Properties',
                'item' => route('listings.index'),
            ],
        ];

        $position = 3;
        if ($property->area) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $property->area->name_en,
                'item' => route('listings.index', ['area' => $property->area->slug]),
            ];
        }

        $items[] = [
            '@type' => 'ListItem',
            'position' => $position,
            'name' => $property->title,
            'item' => route('listings.show', $property),
        ];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }
}
