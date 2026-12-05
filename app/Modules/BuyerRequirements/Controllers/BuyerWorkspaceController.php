<?php

namespace App\Modules\BuyerRequirements\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\BuyerRequirement;
use App\Models\District;
use App\Models\Lead;
use App\Models\PropertyCategory;
use App\Models\SavedProperty;
use App\Modules\BuyerRequirements\Requests\StoreBuyerRequirementRequest;
use App\Modules\Matching\Services\MatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BuyerWorkspaceController extends Controller
{
    public function __construct(
        private readonly MatchingService $matchingService,
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();

        $savedProperties = SavedProperty::query()
            ->where('user_id', $user->id)
            ->with(['property.area.district', 'property.category', 'property.media', 'property.organization'])
            ->orderByDesc('created_at')
            ->get();

        $enquiries = Lead::query()
            ->where('buyer_user_id', $user->id)
            ->with(['property.area', 'organization', 'stage', 'appointments'])
            ->latest()
            ->get();

        $requirements = BuyerRequirement::query()
            ->where('user_id', $user->id)
            ->with(['category', 'area.district', 'district'])
            ->latest()
            ->get();

        $requirementMatches = [];
        foreach ($requirements->where('status', 'active') as $req) {
            $requirementMatches[$req->id] = $this->matchingService->findMatchesForRequirement($req, 50, 3);
        }

        return view('buyer.dashboard', [
            'user' => $user,
            'savedProperties' => $savedProperties,
            'enquiries' => $enquiries,
            'requirements' => $requirements,
            'requirementMatches' => $requirementMatches,
            'categories' => PropertyCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'districts' => District::where('is_active', true)->orderBy('sort_order')->get(),
            'areas' => Area::with('district')->where('is_active', true)->orderBy('name_en')->get(),
        ]);
    }

    public function storeRequirement(StoreBuyerRequirementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $prefix = $data['intent'] === 'rent' ? 'BD-RENT-' : 'BD-BUY-';

        $area = ! empty($data['area_id']) ? Area::find($data['area_id']) : null;
        $districtId = $data['district_id'] ?? $area?->district_id;

        do {
            $code = $prefix.random_int(10000, 99999).Str::upper(Str::random(2));
        } while (BuyerRequirement::where('reference_code', $code)->exists());

        $requirement = BuyerRequirement::create([
            'reference_code' => $code,
            'user_id' => $request->user()->id,
            'category_id' => $data['category_id'] ?? null,
            'area_id' => $data['area_id'] ?? null,
            'district_id' => $districtId,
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

        return back()->with('status', "Buyer requirement {$requirement->reference_code} published for smart matching.");
    }

    public function updateRequirement(Request $request, BuyerRequirement $requirement): RedirectResponse
    {
        Gate::authorize('update', $requirement);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['active', 'paused', 'fulfilled', 'expired'])],
        ]);

        $requirement->update(['status' => $validated['status']]);

        return back()->with('status', "Requirement {$requirement->reference_code} marked as {$validated['status']}.");
    }

    public function removeSavedProperty(Request $request, SavedProperty $savedProperty): RedirectResponse
    {
        if ($savedProperty->user_id !== $request->user()->id) {
            abort(403);
        }

        $savedProperty->delete();

        return back()->with('status', 'Property removed from your saved list.');
    }
}
