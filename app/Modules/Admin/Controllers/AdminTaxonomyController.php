<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\PropertyCategory;
use App\Models\Upazila;
use App\Models\User;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminTaxonomyController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->string('tab')->toString();
        if (! in_array($tab, ['categories', 'locations'], true)) {
            $tab = 'categories';
        }

        $groupFilter = $request->string('group_type')->toString();
        $divisionFilter = $request->string('division_id')->toString();
        $search = trim($request->string('q')->toString());

        $categoriesQuery = PropertyCategory::query()
            ->with('parent:id,name_en')
            ->withCount('properties')
            ->orderBy('sort_order')
            ->orderBy('name_en');

        if (in_array($groupFilter, ['residential', 'commercial', 'land'], true)) {
            $categoriesQuery->where('group_type', $groupFilter);
        }

        $areasQuery = Area::query()
            ->with(['upazila:id,name_en,district_id', 'district:id,name_en,division_id', 'district.division:id,name_en'])
            ->withCount('properties')
            ->orderByDesc('is_popular')
            ->orderBy('sort_order')
            ->orderBy('name_en');

        if ($divisionFilter !== '') {
            $areasQuery->whereHas('district', fn ($q) => $q->where('division_id', $divisionFilter));
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $areasQuery->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(name_en) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(name_bn) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(slug) LIKE ?', [$needle]);
            });
        }

        $divisions = Division::query()
            ->withCount('districts')
            ->orderBy('sort_order')
            ->get();

        $upazilas = Upazila::query()
            ->with('district:id,name_en')
            ->orderBy('name_en')
            ->get(['id', 'district_id', 'name_en']);

        return view('admin.taxonomy', [
            'tab' => $tab,
            'categories' => $categoriesQuery->get(),
            'parentCategories' => PropertyCategory::query()->whereNull('parent_id')->orderBy('sort_order')->get(['id', 'name_en']),
            'areas' => $areasQuery->paginate(20)->withQueryString(),
            'divisions' => $divisions,
            'districtsCount' => District::query()->count(),
            'upazilas' => $upazilas,
            'filters' => [
                'group_type' => $groupFilter,
                'division_id' => $divisionFilter,
                'q' => $search,
            ],
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'group_type' => ['required', 'string', Rule::in(['residential', 'commercial', 'land'])],
            'name_en' => ['required', 'string', 'max:100'],
            'name_bn' => ['nullable', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:property_categories,slug'],
            'icon' => ['nullable', 'string', 'max:60'],
            'parent_id' => ['nullable', 'uuid', 'exists:property_categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $slug = ! empty($validated['slug']) ? $validated['slug'] : Str::slug($validated['name_en']);
        if (PropertyCategory::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $category = PropertyCategory::create([
            'parent_id' => $validated['parent_id'] ?? null,
            'group_type' => $validated['group_type'],
            'name_en' => $validated['name_en'],
            'name_bn' => $validated['name_bn'] ?? null,
            'slug' => $slug,
            'icon' => $validated['icon'] ?? 'apartment',
            'is_active' => true,
            'sort_order' => (int) ($validated['sort_order'] ?? 50),
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->auditLogger->log(
            action: 'taxonomy.category.created',
            auditable: $category,
            newValues: $category->only(['name_en', 'slug', 'group_type']),
            actor: $actor,
            request: $request,
        );

        return redirect()->route('admin.taxonomy.index', ['tab' => 'categories'])
            ->with('success', "Category \"{$category->name_en}\" added.");
    }

    public function updateCategory(Request $request, PropertyCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $old = ['is_active' => $category->is_active];
        $category->update(['is_active' => (bool) $validated['is_active']]);

        /** @var User $actor */
        $actor = $request->user();
        $this->auditLogger->log(
            action: 'taxonomy.category.toggled',
            auditable: $category,
            oldValues: $old,
            newValues: ['is_active' => $category->is_active],
            actor: $actor,
            request: $request,
        );

        return back()->with('success', "Category \"{$category->name_en}\" updated.");
    }

    public function storeArea(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'upazila_id' => ['required', 'uuid', 'exists:upazilas,id'],
            'name_en' => ['required', 'string', 'max:120'],
            'name_bn' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_popular' => ['nullable', 'boolean'],
        ]);

        $upazila = Upazila::query()->findOrFail($validated['upazila_id']);
        $slug = Str::slug($validated['name_en']);
        if (Area::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $area = Area::create([
            'upazila_id' => $upazila->id,
            'district_id' => $upazila->district_id,
            'slug' => $slug,
            'name_en' => $validated['name_en'],
            'name_bn' => $validated['name_bn'],
            'postal_code' => $validated['postal_code'] ?? null,
            'is_popular' => (bool) ($validated['is_popular'] ?? false),
            'is_active' => true,
            'sort_order' => 50,
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->auditLogger->log(
            action: 'taxonomy.area.created',
            auditable: $area,
            newValues: $area->only(['name_en', 'slug', 'is_popular']),
            actor: $actor,
            request: $request,
        );

        return redirect()->route('admin.taxonomy.index', ['tab' => 'locations'])
            ->with('success', "Area \"{$area->name_en}\" created.");
    }

    public function updateArea(Request $request, Area $area): RedirectResponse
    {
        $validated = $request->validate([
            'is_popular' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $area->only(['is_popular', 'is_active']);
        $updates = [];

        if (array_key_exists('is_popular', $validated) && $validated['is_popular'] !== null) {
            $updates['is_popular'] = (bool) $validated['is_popular'];
        }
        if (array_key_exists('is_active', $validated) && $validated['is_active'] !== null) {
            $updates['is_active'] = (bool) $validated['is_active'];
        }

        if ($updates !== []) {
            $area->update($updates);

            /** @var User $actor */
            $actor = $request->user();
            $this->auditLogger->log(
                action: 'taxonomy.area.updated',
                auditable: $area,
                oldValues: $old,
                newValues: $updates,
                actor: $actor,
                request: $request,
            );
        }

        return redirect()->route('admin.taxonomy.index', ['tab' => 'locations'])
            ->with('success', "Area \"{$area->name_en}\" updated.");
    }
}
