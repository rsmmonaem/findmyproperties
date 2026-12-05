<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Services;

use App\Models\AnalyticsEvent;
use App\Models\Area;
use App\Models\BuyerRequirement;
use App\Models\PropertyCategory;
use App\Models\User;
use App\Modules\Search\Services\SearchService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicRequirementService
{
    public function __construct(
        private readonly SearchService $searchService,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listPublicRequirements(array $filters, ?User $viewer = null): LengthAwarePaginator
    {
        $allowedPrivacy = ['anonymized_public'];
        if ($viewer && in_array($viewer->active_persona, ['seller', 'agent'], true)) {
            $allowedPrivacy[] = 'verified_sellers';
            if ($viewer->active_persona === 'agent') {
                $allowedPrivacy[] = 'agents_only';
            }
        }

        $query = BuyerRequirement::query()
            ->where('status', 'active')
            ->whereIn('privacy_level', $allowedPrivacy)
            ->with(['category', 'area.district'])
            ->orderByRaw("CASE WHEN urgency = 'urgent' THEN 0 WHEN urgency = 'within_1_month' THEN 1 ELSE 2 END")
            ->latest();

        if (! empty($filters['intent']) && in_array($filters['intent'], ['buy', 'rent'], true)) {
            $query->where('intent', $filters['intent']);
        }

        if (! empty($filters['area'])) {
            $areaSlug = trim((string) $filters['area']);
            $query->whereHas('area', fn ($q) => $q->where('slug', $areaSlug));
        }

        if (! empty($filters['category'])) {
            $catSlug = trim((string) $filters['category']);
            $query->whereHas('category', fn ($q) => $q->where('slug', $catSlug));
        }

        if (! empty($filters['urgency'])) {
            $query->where('urgency', trim((string) $filters['urgency']));
        }

        if (! empty($filters['q'])) {
            $term = trim((string) $filters['q']);
            $driver = DB::connection()->getDriverName();
            $op = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
            $pattern = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';

            $query->where(function ($q) use ($op, $pattern): void {
                $q->where('title', $op, $pattern)
                    ->orWhere('description', $op, $pattern)
                    ->orWhere('reference_code', $op, $pattern);
            });
        }

        return $query->paginate(12)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRequirement(User $user, array $data): BuyerRequirement
    {
        $area = ! empty($data['area_id']) ? Area::query()->find($data['area_id']) : null;

        $requirement = BuyerRequirement::create([
            'reference_code' => $this->generateReferenceCode($data['intent']),
            'user_id' => $user->id,
            'category_id' => $data['category_id'] ?? null,
            'area_id' => $area?->id,
            'district_id' => $area?->district_id,
            'intent' => $data['intent'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'budget_min' => $data['budget_min'] ?? null,
            'budget_max' => $data['budget_max'],
            'min_size_sqft' => $data['min_size_sqft'] ?? null,
            'max_size_sqft' => $data['max_size_sqft'] ?? null,
            'min_bedrooms' => $data['min_bedrooms'] ?? null,
            'min_bathrooms' => $data['min_bathrooms'] ?? null,
            'preferred_facing' => $data['preferred_facing'] ?? null,
            'payment_method' => $data['payment_method'] ?? 'cash_or_loan',
            'urgency' => $data['urgency'] ?? 'normal',
            'privacy_level' => $data['privacy_level'] ?? 'anonymized_public',
            'status' => 'active',
            'needed_by' => now()->addDays(45),
            'expires_at' => now()->addDays(90),
        ]);

        AnalyticsEvent::create([
            'user_id' => $user->id,
            'session_id' => session()->getId() ?: null,
            'event_name' => 'buyer_requirement_created',
            'active_persona' => $user->active_persona,
            'route_name' => 'requirements.store',
            'properties' => [
                'requirement_id' => $requirement->id,
                'intent' => $requirement->intent,
                'area_slug' => $area?->slug,
                'budget_max' => $requirement->budget_max,
            ],
            'created_at' => now(),
        ]);

        SearchService::bumpCacheVersion();

        return $requirement;
    }

    /**
     * @return Collection<int, Area>
     */
    public function getAreas(): Collection
    {
        return $this->searchService->getFilterAreas();
    }

    /**
     * @return Collection<int, PropertyCategory>
     */
    public function getCategories(): Collection
    {
        return $this->searchService->getFilterCategories();
    }

    private function generateReferenceCode(string $intent): string
    {
        $prefix = $intent === 'rent' ? 'BD-RENT-' : 'BD-BUY-';

        do {
            $code = $prefix.strtoupper(Str::random(6));
        } while (BuyerRequirement::query()->where('reference_code', $code)->exists());

        return $code;
    }
}
