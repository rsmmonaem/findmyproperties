<?php

namespace App\Modules\Matching\Services;

use App\Models\BuyerRequirement;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Collection;

class MatchingService
{
    /**
     * Score a published Property against an active BuyerRequirement with explainable criterion breakdown.
     *
     * @return array{
     *   score: int,
     *   grade: string,
     *   breakdown: array<string, array{label: string, earned: int, max: int, reason: string}>,
     *   matched_reasons: list<string>
     * }
     */
    public function scoreRequirementAgainstProperty(BuyerRequirement $requirement, Property $property): array
    {
        $breakdown = [];
        $reasons = [];

        // 1. Intent Alignment (20 pts)
        $reqIntent = $requirement->intent === 'buy' ? 'sell' : $requirement->intent;
        $propIntent = $property->intent === 'lease' ? 'rent' : $property->intent;
        if ($reqIntent === $propIntent) {
            $intentPts = 20;
            $intentReason = 'Exact intent match ('.ucfirst($requirement->intent).' ↔ '.ucfirst($property->intent).')';
            $reasons[] = $intentReason;
        } else {
            $intentPts = 0;
            $intentReason = 'Intent mismatch ('.ucfirst($requirement->intent).' vs '.ucfirst($property->intent).')';
        }
        $breakdown['intent'] = ['label' => 'Transaction Intent', 'earned' => $intentPts, 'max' => 20, 'reason' => $intentReason];

        // 2. Location Alignment (25 pts)
        $propDistrictId = $property->area?->district_id ?? $property->location?->district_id;
        if ($requirement->area_id && $property->area_id === $requirement->area_id) {
            $locPts = 25;
            $locReason = 'Exact area match: '.($property->area?->name_en ?? 'Target Area');
            $reasons[] = $locReason;
        } elseif ($requirement->district_id && $propDistrictId === $requirement->district_id) {
            $locPts = 14;
            $locReason = 'Same district ('.($property->area?->district?->name_en ?? 'District').'), nearby area';
            $reasons[] = $locReason;
        } elseif (! $requirement->area_id && ! $requirement->district_id) {
            $locPts = 18;
            $locReason = 'Open location preference';
        } else {
            $locPts = 0;
            $locReason = 'Different area/district ('.($property->area?->name_en ?? 'N/A').')';
        }
        $breakdown['location'] = ['label' => 'Location Proximity', 'earned' => $locPts, 'max' => 25, 'reason' => $locReason];

        // 3. Budget Fit (25 pts)
        $price = (int) $property->asking_price;
        $minBudget = (int) ($requirement->budget_min ?? 0);
        $maxBudget = (int) $requirement->budget_max;

        if ($price >= $minBudget && $price <= $maxBudget) {
            $budgetPts = 25;
            $budgetReason = 'Within target budget (৳'.number_format($price).')';
            $reasons[] = $budgetReason;
        } elseif ($price < $minBudget && $minBudget > 0 && $price >= ($minBudget * 0.85)) {
            $budgetPts = 20;
            $budgetReason = 'Under budget floor by ≤15% (good value)';
            $reasons[] = $budgetReason;
        } elseif ($maxBudget > 0 && $price <= ($maxBudget * 1.10)) {
            $budgetPts = 15;
            $budgetReason = 'Within +10% stretch of max budget';
            $reasons[] = $budgetReason;
        } elseif ($maxBudget > 0 && $price <= ($maxBudget * 1.25)) {
            $budgetPts = 7;
            $budgetReason = 'Within +25% stretch (negotiable potential)';
        } else {
            $budgetPts = 0;
            $budgetReason = 'Outside budget ceiling (৳'.number_format($maxBudget).')';
        }
        $breakdown['budget'] = ['label' => 'Budget Fit', 'earned' => $budgetPts, 'max' => 25, 'reason' => $budgetReason];

        // 4. Category Alignment (15 pts)
        if (! $requirement->category_id) {
            $catPts = 12;
            $catReason = 'Open property category';
        } elseif ($property->category_id === $requirement->category_id) {
            $catPts = 15;
            $catReason = 'Exact category: '.($property->category?->name_en ?? 'Matched');
            $reasons[] = $catReason;
        } elseif ($property->category?->group_type && $requirement->category?->group_type === $property->category->group_type) {
            $catPts = 8;
            $catReason = 'Same group ('.ucfirst($property->category->group_type).')';
        } else {
            $catPts = 0;
            $catReason = 'Different category ('.($property->category?->name_en ?? 'N/A').')';
        }
        $breakdown['category'] = ['label' => 'Category Match', 'earned' => $catPts, 'max' => 15, 'reason' => $catReason];

        // 5. Size, Bedrooms & Facing Specs (15 pts)
        $specPts = 0;
        $specDetails = [];

        $propSize = (float) $property->size_value;
        $minSize = $requirement->min_size_sqft ? (float) $requirement->min_size_sqft : null;
        $maxSize = $requirement->max_size_sqft ? (float) $requirement->max_size_sqft : null;

        if ($minSize === null && $maxSize === null) {
            $specPts += 7;
        } elseif ($property->size_unit === 'sqft') {
            $aboveMin = $minSize === null || $propSize >= $minSize;
            $belowMax = $maxSize === null || $propSize <= $maxSize;
            if ($aboveMin && $belowMax) {
                $specPts += 7;
                $specDetails[] = number_format($propSize).' sqft in range';
            } elseif (($minSize === null || $propSize >= $minSize * 0.85) && ($maxSize === null || $propSize <= $maxSize * 1.15)) {
                $specPts += 4;
                $specDetails[] = number_format($propSize).' sqft near range';
            }
        }

        if ($requirement->min_bedrooms === null) {
            $specPts += 5;
        } elseif ($property->bedrooms !== null && $property->bedrooms >= $requirement->min_bedrooms) {
            $specPts += 5;
            $specDetails[] = "{$property->bedrooms} beds meets {$requirement->min_bedrooms}+ req";
        } elseif ($property->bedrooms !== null && $property->bedrooms === ($requirement->min_bedrooms - 1)) {
            $specPts += 2;
        }

        if ($requirement->preferred_facing === null || $property->facing === $requirement->preferred_facing) {
            $specPts += 2;
            if ($requirement->preferred_facing) {
                $specDetails[] = ucfirst($requirement->preferred_facing).' facing';
            }
        }

        if ($requirement->min_bathrooms === null || ($property->bathrooms !== null && $property->bathrooms >= $requirement->min_bathrooms)) {
            $specPts += 1;
        }

        if ($specDetails !== []) {
            $reasons[] = implode(', ', $specDetails);
        }

        $breakdown['specs'] = [
            'label' => 'Size & Specs',
            'earned' => $specPts,
            'max' => 15,
            'reason' => $specDetails !== [] ? implode(' · ', $specDetails) : 'Standard specification alignment',
        ];

        $totalScore = min(100, $intentPts + $locPts + $budgetPts + $catPts + $specPts);
        $grade = match (true) {
            $totalScore >= 85 => 'Excellent Match',
            $totalScore >= 70 => 'Strong Match',
            $totalScore >= 50 => 'Potential Match',
            default => 'Low Fit',
        };

        return [
            'score' => $totalScore,
            'grade' => $grade,
            'breakdown' => $breakdown,
            'matched_reasons' => $reasons,
        ];
    }

    /**
     * Find explainable Requirement ↔ Property matches for an Agent.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function findMatchesForAgent(User $agent, ?string $requirementId = null, int $minScore = 45, int $limit = 30): Collection
    {
        $requirements = BuyerRequirement::query()
            ->where('status', 'active')
            ->when($requirementId, fn ($q) => $q->where('id', $requirementId))
            ->with(['category', 'area.district', 'district', 'user'])
            ->latest()
            ->get();

        $properties = Property::published()
            ->with(['category', 'area.district', 'location', 'organization', 'media'])
            ->get();

        $matches = collect();

        foreach ($requirements as $requirement) {
            foreach ($properties as $property) {
                $reqIntent = $requirement->intent === 'buy' ? 'sell' : $requirement->intent;
                $propIntent = $property->intent === 'lease' ? 'rent' : $property->intent;
                if ($reqIntent !== $propIntent) {
                    continue;
                }

                $evaluation = $this->scoreRequirementAgainstProperty($requirement, $property);
                if ($evaluation['score'] < $minScore) {
                    continue;
                }

                $matches->push([
                    'requirement' => $requirement,
                    'property' => $property,
                    'buyer_label' => $this->anonymizedBuyerLabel($requirement, $agent),
                    'score' => $evaluation['score'],
                    'grade' => $evaluation['grade'],
                    'breakdown' => $evaluation['breakdown'],
                    'matched_reasons' => $evaluation['matched_reasons'],
                ]);
            }
        }

        return $matches->sortByDesc('score')->take($limit)->values();
    }

    /**
     * Find matching published properties for a specific BuyerRequirement.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function findMatchesForRequirement(BuyerRequirement $requirement, int $minScore = 45, int $limit = 8): Collection
    {
        $properties = Property::published()
            ->with(['category', 'area.district', 'location', 'organization', 'media'])
            ->get();

        $matches = collect();
        foreach ($properties as $property) {
            $reqIntent = $requirement->intent === 'buy' ? 'sell' : $requirement->intent;
            $propIntent = $property->intent === 'lease' ? 'rent' : $property->intent;
            if ($reqIntent !== $propIntent) {
                continue;
            }

            $evaluation = $this->scoreRequirementAgainstProperty($requirement, $property);
            if ($evaluation['score'] < $minScore) {
                continue;
            }

            $matches->push([
                'property' => $property,
                'score' => $evaluation['score'],
                'grade' => $evaluation['grade'],
                'breakdown' => $evaluation['breakdown'],
                'matched_reasons' => $evaluation['matched_reasons'],
            ]);
        }

        return $matches->sortByDesc('score')->take($limit)->values();
    }

    public function anonymizedBuyerLabel(BuyerRequirement $requirement, User $viewer): string
    {
        if ($requirement->user_id === $viewer->id) {
            return $requirement->user?->name ?? 'You';
        }

        $isVerifiedAgent = $viewer->agentProfile?->verification_status === 'verified';
        if ($requirement->privacy_level === 'agents_only' && $isVerifiedAgent) {
            return ($requirement->user?->name ?? 'Verified Buyer').' (Verified Agent Access)';
        }

        return 'Protected Buyer · '.$requirement->reference_code;
    }
}
