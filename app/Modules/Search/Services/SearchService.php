<?php

declare(strict_types=1);

namespace App\Modules\Search\Services;

use App\Models\Area;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Modules\Marketplace\Support\PriceFormatter;
use App\Modules\Search\Data\PropertySearchCriteria;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SearchService
{
    private const CACHE_VERSION_KEY = 'fmp:marketplace:cache_version';

    private const CACHE_TTL_SECONDS = 300;

    public static function bumpCacheVersion(): void
    {
        $current = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        Cache::forever(self::CACHE_VERSION_KEY, $current + 1);
    }

    public function cacheVersion(): int
    {
        return (int) Cache::get(self::CACHE_VERSION_KEY, 1);
    }

    public function search(PropertySearchCriteria $criteria): LengthAwarePaginator
    {
        $version = $this->cacheVersion();

        // Store only plain scalar IDs and totals in Redis so `serializable_classes => false` stays intact
        $cached = Cache::remember(
            $criteria->cacheKey($version),
            self::CACHE_TTL_SECONDS,
            function () use ($criteria): array {
                $baseQuery = $this->buildQuery($criteria);
                $total = (clone $baseQuery)->count();
                $offset = ($criteria->page - 1) * $criteria->perPage;

                $ids = $baseQuery
                    ->offset($offset)
                    ->limit($criteria->perPage)
                    ->pluck('properties.id')
                    ->all();

                return [
                    'ids' => $ids,
                    'total' => $total,
                ];
            }
        );

        $ids = $cached['ids'] ?? [];
        $total = (int) ($cached['total'] ?? 0);

        if ($ids === []) {
            $items = collect();
        } else {
            $orderMap = array_flip($ids);
            $items = Property::query()
                ->whereIn('id', $ids)
                ->with([
                    'category',
                    'area.district.division',
                    'area.upazila.district.division',
                    'locality',
                    'organization',
                    'media',
                    'attributes',
                ])
                ->get()
                ->sortBy(fn (Property $p): int => $orderMap[$p->id] ?? PHP_INT_MAX)
                ->values();
        }

        return (new Paginator(
            items: $items,
            total: $total,
            perPage: $criteria->perPage,
            currentPage: $criteria->page,
            options: ['path' => Paginator::resolveCurrentPath()],
        ))->withQueryString();
    }

    public function buildQuery(PropertySearchCriteria $criteria): Builder
    {
        $query = Property::query()->published();

        $this->applyIntentFilter($query, $criteria->intent);
        $this->applyKeywordFilter($query, $criteria->keyword);
        $this->applyLocationFilters($query, $criteria);
        $this->applyCategoryFilter($query, $criteria->categorySlugs);
        $this->applyNumericFilters($query, $criteria);
        $this->applyStatusAndOwnerFilters($query, $criteria);
        $this->applyAmenitiesFilter($query, $criteria->amenities);
        $this->applySpatialRadiusFilter($query, $criteria);
        $this->applySorting($query, $criteria->sort);

        return $query;
    }

    /**
     * @return array{buy: int, rent: int, roommates: int, commercial: int, land: int, total: int}
     */
    public function getModeCounts(): array
    {
        $version = $this->cacheVersion();

        return Cache::remember("fmp:search:mode_counts:v{$version}", self::CACHE_TTL_SECONDS, function (): array {
            $base = Property::query()->published();

            return [
                'buy' => (clone $base)->whereIn('intent', ['sell', 'buy'])->count(),
                'rent' => (clone $base)->whereIn('intent', ['rent', 'lease'])->count(),
                'roommates' => (clone $base)->where('intent', 'roommate')->count(),
                'commercial' => (clone $base)->whereHas('category', fn (Builder $q) => $q->where('group_type', 'commercial'))->count(),
                'land' => (clone $base)->whereHas('category', fn (Builder $q) => $q->where('group_type', 'land'))->count(),
                'total' => (clone $base)->count(),
            ];
        });
    }

    /**
     * @return Collection<int, Area>
     */
    public function getFilterAreas(): Collection
    {
        $version = $this->cacheVersion();

        $counts = Cache::remember("fmp:search:area_counts:v{$version}", self::CACHE_TTL_SECONDS, function (): array {
            return Property::query()
                ->published()
                ->selectRaw('area_id, COUNT(*) as aggregate_count')
                ->groupBy('area_id')
                ->pluck('aggregate_count', 'area_id')
                ->map(fn (mixed $val): int => (int) $val)
                ->all();
        });

        return Area::query()
            ->where('is_active', true)
            ->with('district')
            ->orderByDesc('is_popular')
            ->orderBy('sort_order')
            ->get()
            ->each(function (Area $area) use ($counts): void {
                $area->setAttribute('properties_count', $counts[$area->id] ?? 0);
            });
    }

    /**
     * @return Collection<int, PropertyCategory>
     */
    public function getFilterCategories(): Collection
    {
        $version = $this->cacheVersion();

        $rows = Cache::remember("fmp:search:categories_raw:v{$version}", self::CACHE_TTL_SECONDS, function (): array {
            return PropertyCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'parent_id', 'group_type', 'name_en', 'name_bn', 'slug', 'icon', 'is_active', 'sort_order'])
                ->toArray();
        });

        return PropertyCategory::hydrate($rows);
    }

    /**
     * Build dismissible active filter pill metadata for the UI.
     *
     * @return list<array{key: string, value: ?string, label: string}>
     */
    public function buildActivePills(PropertySearchCriteria $criteria, Collection $areas, Collection $categories): array
    {
        $pills = [];

        if ($criteria->keyword !== null) {
            $pills[] = ['key' => 'q', 'value' => null, 'label' => '"'.$criteria->keyword.'"'];
        }

        if ($criteria->intent !== null && $criteria->intent !== 'all') {
            $intentLabel = match ($criteria->intent) {
                'buy', 'sell' => 'Buy (ক্রয়)',
                'rent', 'lease' => 'Rent (ভাড়া)',
                'roommates', 'roommate' => 'Roommates (রুমমেট)',
                'commercial' => 'Commercial (বাণিজ্যিক)',
                'land' => 'Land / Plot (জমি)',
                default => ucfirst($criteria->intent),
            };
            $pills[] = ['key' => 'intent', 'value' => null, 'label' => $intentLabel];
        }

        $areaMap = $areas->keyBy('slug');
        foreach ($criteria->areaSlugs as $slug) {
            $area = $areaMap->get($slug);
            $pills[] = [
                'key' => 'areas',
                'value' => $slug,
                'label' => $area ? ($area->name_bn ?: $area->name_en) : ucfirst(str_replace('-', ' ', $slug)),
            ];
        }

        $catMap = $categories->keyBy('slug');
        foreach ($criteria->categorySlugs as $slug) {
            $cat = $catMap->get($slug);
            $pills[] = [
                'key' => 'category',
                'value' => $slug,
                'label' => $cat ? $cat->name_en : ucfirst(str_replace('-', ' ', $slug)),
            ];
        }

        if ($criteria->minPrice !== null || $criteria->maxPrice !== null) {
            $minLabel = $criteria->minPrice !== null ? PriceFormatter::formatBdt($criteria->minPrice) : '৳0';
            $maxLabel = $criteria->maxPrice !== null ? PriceFormatter::formatBdt($criteria->maxPrice) : 'Any';
            $pills[] = ['key' => 'price', 'value' => null, 'label' => "{$minLabel} – {$maxLabel}"];
        }

        if ($criteria->minSize !== null || $criteria->maxSize !== null) {
            $sMin = $criteria->minSize !== null ? number_format($criteria->minSize) : '0';
            $sMax = $criteria->maxSize !== null ? number_format($criteria->maxSize) : '∞';
            $pills[] = ['key' => 'size', 'value' => null, 'label' => "{$sMin} – {$sMax} Sqft"];
        }

        if ($criteria->minBeds !== null) {
            $pills[] = ['key' => 'beds', 'value' => null, 'label' => "{$criteria->minBeds}+ Bedrooms"];
        }

        if ($criteria->constructionStatus !== null) {
            $pills[] = [
                'key' => 'construction_status',
                'value' => null,
                'label' => ucwords(str_replace('_', ' ', $criteria->constructionStatus)),
            ];
        }

        if ($criteria->verifiedOnly) {
            $pills[] = ['key' => 'verified_only', 'value' => null, 'label' => 'Verified Only'];
        }

        return $pills;
    }

    private function applyIntentFilter(Builder $query, ?string $intent): void
    {
        if ($intent === null || $intent === 'all') {
            return;
        }

        match ($intent) {
            'buy', 'sell' => $query->whereIn('intent', ['sell', 'buy']),
            'rent', 'lease' => $query->whereIn('intent', ['rent', 'lease']),
            'roommate', 'roommates' => $query->where('intent', 'roommate'),
            'commercial' => $query->whereHas('category', fn (Builder $q) => $q->where('group_type', 'commercial')),
            'land' => $query->whereHas('category', fn (Builder $q) => $q->where('group_type', 'land')),
            default => $query->where('intent', $intent),
        };
    }

    private function applyKeywordFilter(Builder $query, ?string $keyword): void
    {
        if ($keyword === null) {
            return;
        }

        $driver = DB::connection($query->getModel()->getConnectionName())->getDriverName();
        $likeOp = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
        $pattern = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $keyword).'%';

        $query->where(function (Builder $q) use ($driver, $likeOp, $pattern, $keyword): void {
            if ($driver === 'pgsql') {
                $q->whereRaw("search_vector @@ websearch_to_tsquery('english', ?)", [$keyword])
                    ->orWhereRaw("search_vector @@ plainto_tsquery('simple', ?)", [$keyword])
                    ->orWhere('title', $likeOp, $pattern)
                    ->orWhere('title_bn', $likeOp, $pattern)
                    ->orWhere('address', $likeOp, $pattern)
                    ->orWhere('reference_code', $likeOp, $pattern);
            } else {
                $q->where('title', $likeOp, $pattern)
                    ->orWhere('title_bn', $likeOp, $pattern)
                    ->orWhere('description', $likeOp, $pattern)
                    ->orWhere('address', $likeOp, $pattern)
                    ->orWhere('reference_code', $likeOp, $pattern);
            }

            $q->orWhereHas('area', function (Builder $areaQuery) use ($likeOp, $pattern): void {
                $areaQuery->where('name_en', $likeOp, $pattern)
                    ->orWhere('name_bn', $likeOp, $pattern)
                    ->orWhere('slug', $likeOp, $pattern);
            })->orWhereHas('locality', function (Builder $locQuery) use ($likeOp, $pattern): void {
                $locQuery->where('name_en', $likeOp, $pattern)
                    ->orWhere('name_bn', $likeOp, $pattern);
            });
        });
    }

    private function applyLocationFilters(Builder $query, PropertySearchCriteria $criteria): void
    {
        if ($criteria->areaSlugs !== []) {
            $query->whereHas('area', fn (Builder $q) => $q->whereIn('slug', $criteria->areaSlugs));
        }

        if ($criteria->districtSlug !== null) {
            $query->whereHas('area.district', fn (Builder $q) => $q->where('slug', $criteria->districtSlug));
        }

        if ($criteria->divisionSlug !== null) {
            $query->whereHas('area.district.division', fn (Builder $q) => $q->where('slug', $criteria->divisionSlug));
        }
    }

    /**
     * @param  list<string>  $categorySlugs
     */
    private function applyCategoryFilter(Builder $query, array $categorySlugs): void
    {
        if ($categorySlugs === []) {
            return;
        }

        $query->whereHas('category', function (Builder $q) use ($categorySlugs): void {
            $q->whereIn('slug', $categorySlugs)
                ->orWhereIn('group_type', $categorySlugs);
        });
    }

    private function applyNumericFilters(Builder $query, PropertySearchCriteria $criteria): void
    {
        if ($criteria->minPrice !== null) {
            $query->where('asking_price', '>=', $criteria->minPrice);
        }

        if ($criteria->maxPrice !== null) {
            $query->where('asking_price', '<=', $criteria->maxPrice);
        }

        if ($criteria->minSize !== null) {
            $query->where('size_value', '>=', $criteria->minSize);
        }

        if ($criteria->maxSize !== null) {
            $query->where('size_value', '<=', $criteria->maxSize);
        }

        if ($criteria->minBeds !== null) {
            $query->where('bedrooms', '>=', $criteria->minBeds);
        }
    }

    private function applyStatusAndOwnerFilters(Builder $query, PropertySearchCriteria $criteria): void
    {
        if ($criteria->constructionStatus !== null) {
            $query->where('construction_status', $criteria->constructionStatus);
        }

        if ($criteria->verifiedOnly) {
            $query->verified();
        }

        if ($criteria->postedBy !== []) {
            $query->where(function (Builder $q) use ($criteria): void {
                if (in_array('individual', $criteria->postedBy, true) || in_array('direct_owner', $criteria->postedBy, true)) {
                    $q->orWhere('is_direct_owner', true)
                        ->orWhereHas('organization', fn (Builder $org) => $org->where('type', 'individual'));
                }

                if (in_array('developer', $criteria->postedBy, true)) {
                    $q->orWhereHas('organization', fn (Builder $org) => $org->where('type', 'developer'));
                }

                if (in_array('agent', $criteria->postedBy, true) || in_array('agency', $criteria->postedBy, true)) {
                    $q->orWhereHas('organization', fn (Builder $org) => $org->where('type', 'agency'));
                }
            });
        }
    }

    /**
     * @param  list<string>  $amenities
     */
    private function applyAmenitiesFilter(Builder $query, array $amenities): void
    {
        foreach ($amenities as $amenity) {
            match ($amenity) {
                'parking' => $query->where('parking_spaces', '>', 0),
                'rajuk' => $query->where('is_rajuk_approved', true),
                'lift' => $query->whereHas('attributes', fn (Builder $q) => $q->where('attribute_key', 'lift')),
                'generator' => $query->whereHas('attributes', fn (Builder $q) => $q->where('attribute_key', 'generator_backup')),
                default => null,
            };
        }
    }

    private function applySpatialRadiusFilter(Builder $query, PropertySearchCriteria $criteria): void
    {
        if ($criteria->latitude === null || $criteria->longitude === null) {
            return;
        }

        $driver = DB::connection($query->getModel()->getConnectionName())->getDriverName();
        $radiusMeters = $criteria->radiusKm * 1000;

        if ($driver === 'pgsql') {
            $query->withinRadius($criteria->latitude, $criteria->longitude, $radiusMeters);

            return;
        }

        $latDelta = $criteria->radiusKm / 111.0;
        $lngDelta = $criteria->radiusKm / (111.0 * max(0.1, cos(deg2rad($criteria->latitude))));

        $query->whereBetween('latitude', [$criteria->latitude - $latDelta, $criteria->latitude + $latDelta])
            ->whereBetween('longitude', [$criteria->longitude - $lngDelta, $criteria->longitude + $lngDelta]);
    }

    private function applySorting(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderBy('asking_price')->orderByDesc('published_at'),
            'price_desc' => $query->orderByDesc('asking_price')->orderByDesc('published_at'),
            'verified_first' => $query->orderByRaw("CASE WHEN verification_status = 'verified' THEN 0 ELSE 1 END")
                ->orderByDesc('is_direct_owner')
                ->orderByDesc('published_at'),
            'featured' => $query->orderByDesc('is_sponsored')
                ->orderByDesc('is_featured')
                ->orderByDesc('published_at'),
            default => $query->orderByDesc('is_sponsored')
                ->orderByDesc('published_at')
                ->orderByDesc('created_at'),
        };
    }
}
