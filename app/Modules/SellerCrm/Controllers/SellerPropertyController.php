<?php

namespace App\Modules\SellerCrm\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Locality;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Modules\Organizations\Support\HasTenantContext;
use App\Modules\SellerCrm\Requests\StorePropertyRequest;
use App\Modules\SellerCrm\Requests\UpdatePropertyRequest;
use App\Modules\SellerCrm\Services\PropertyManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SellerPropertyController extends Controller
{
    use HasTenantContext;

    public function __construct(
        private readonly PropertyManagementService $propertyService,
    ) {}

    public function index(Request $request): View
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('viewAny', [Property::class, $organization]);

        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $intent = (string) $request->query('intent', '');

        $properties = Property::forOrganization($organization->id)
            ->with(['category', 'area.district', 'media', 'creator'])
            ->when($status !== 'all' && $status !== '', fn ($q) => $q->where('status', $status))
            ->when($intent !== '', fn ($q) => $q->where('intent', $intent))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('reference_code', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $statusCounts = Property::forOrganization($organization->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('crm.properties.index', [
            'organization' => $organization,
            'member' => $member,
            'properties' => $properties,
            'statusCounts' => $statusCounts,
            'activeStatus' => $status,
            'search' => $search,
            'intent' => $intent,
        ]);
    }

    public function create(Request $request): View
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('create', [Property::class, $organization]);

        return view('crm.properties.create', [
            'organization' => $organization,
            'member' => $member,
            'categories' => PropertyCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'areas' => Area::with('district')->where('is_active', true)->orderBy('name_en')->get(),
            'localities' => Locality::where('is_active', true)->orderBy('name_en')->get(),
        ]);
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('create', [Property::class, $organization]);

        $property = $this->propertyService->create(
            $organization,
            $member,
            $request->user(),
            $request->validated(),
            $request
        );

        return redirect()->route('crm.properties.index')
            ->with('status', "Property {$property->reference_code} created with status ".str_replace('_', ' ', $property->status).'.');
    }

    public function edit(Request $request, Property $property): View
    {
        $organization = $this->tenantOrganization($request);
        $member = $this->tenantMember($request);

        Gate::authorize('update', $property);

        $property->load(['location', 'attributes', 'media', 'statusHistory.actor']);

        return view('crm.properties.edit', [
            'organization' => $organization,
            'member' => $member,
            'property' => $property,
            'categories' => PropertyCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'areas' => Area::with('district')->where('is_active', true)->orderBy('name_en')->get(),
            'localities' => Locality::where('is_active', true)->orderBy('name_en')->get(),
        ]);
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $member = $this->tenantMember($request);

        Gate::authorize('update', $property);

        $this->propertyService->update(
            $property,
            $member,
            $request->user(),
            $request->validated(),
            $request
        );

        return redirect()->route('crm.properties.index')
            ->with('status', "Property {$property->reference_code} updated.");
    }

    public function updateStatus(Request $request, Property $property): RedirectResponse
    {
        $organization = $this->tenantOrganization($request);

        Gate::authorize('publish', $property);

        $allowed = ['draft', 'pending_review', 'paused', 'sold', 'rented', 'archived'];
        if ($organization->verification_status === 'verified') {
            $allowed[] = 'published';
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in($allowed)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->propertyService->updateStatus(
            $property,
            $request->user(),
            $validated['status'],
            $validated['reason'] ?? null,
            $request
        );

        return back()->with('status', "Listing {$property->reference_code} moved to ".str_replace('_', ' ', $validated['status']).'.');
    }
}
