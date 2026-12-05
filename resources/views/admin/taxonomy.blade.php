@extends('layouts.admin')

@section('title', 'Categories & Locations — findmyproperties.xyz')
@section('page_title', 'Taxonomy & Bangladesh Location Hierarchy')
@section('page_subtitle', 'Manage property categories and Division → District → Upazila → Area SEO taxonomy.')

@section('content')
    <div x-data="{ addCatOpen: false, addAreaOpen: false }" class="space-y-5">
        {{-- Tabs & Quick Action --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1">
                <a
                    href="{{ route('admin.taxonomy.index', ['tab' => 'categories']) }}"
                    class="rounded-md px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'categories' ? 'bg-[#00A859] text-white' : 'text-slate-600 hover:text-[#191C1E]' }}"
                >
                    Property Categories ({{ $categories->count() }})
                </a>
                <a
                    href="{{ route('admin.taxonomy.index', ['tab' => 'locations']) }}"
                    class="rounded-md px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'locations' ? 'bg-[#00A859] text-white' : 'text-slate-600 hover:text-[#191C1E]' }}"
                >
                    Bangladesh Locations ({{ $divisions->count() }} Divs / {{ $districtsCount }} Dists)
                </a>
            </div>

            <div class="flex items-center gap-2">
                @if ($tab === 'categories')
                    <button type="button" @click="addCatOpen = true" class="shadcn-btn shadcn-btn-primary text-xs">
                        <span class="material-symbols-outlined text-[16px]">add</span>
                        New Category
                    </button>
                @else
                    <button type="button" @click="addAreaOpen = true" class="shadcn-btn shadcn-btn-primary text-xs">
                        <span class="material-symbols-outlined text-[16px]">add_location</span>
                        New Area
                    </button>
                @endif
            </div>
        </div>

        @if ($tab === 'categories')
            <div class="shadcn-table-wrap">
                <table class="shadcn-table">
                    <thead>
                        <tr>
                            <th>Category (EN / BN)</th>
                            <th>Group Type</th>
                            <th>Slug</th>
                            <th>Listings</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $cat)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-[18px] text-[#00A859]">{{ $cat->icon ?: 'apartment' }}</span>
                                        <div>
                                            <div class="font-semibold text-[#191C1E]">{{ $cat->name_en }}</div>
                                            <div class="text-xs text-slate-500">{{ $cat->name_bn ?: '—' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="shadcn-badge badge-slate">{{ ucfirst($cat->group_type) }}</span></td>
                                <td class="font-mono text-xs text-slate-600">{{ $cat->slug }}</td>
                                <td class="font-display-num font-semibold">{{ $cat->properties_count }}</td>
                                <td>
                                    <span class="shadcn-badge {{ $cat->is_active ? 'badge-emerald' : 'badge-red' }}">
                                        {{ $cat->is_active ? 'Active' : 'Disabled' }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.taxonomy.categories.update', $cat) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $cat->is_active ? 0 : 1 }}">
                                        <button type="submit" class="shadcn-btn shadcn-btn-secondary text-xs">
                                            {{ $cat->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <form method="GET" action="{{ route('admin.taxonomy.index') }}" class="shadcn-card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3">
                <input type="hidden" name="tab" value="locations">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search area name (EN/BN) or slug..." class="shadcn-input sm:col-span-2">
                <select name="division_id" class="shadcn-select">
                    <option value="">All Divisions</option>
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}" @selected($filters['division_id'] === $div->id)>{{ $div->name_en }} ({{ $div->districts_count }} dists)</option>
                    @endforeach
                </select>
                <button type="submit" class="shadcn-btn shadcn-btn-primary">Filter Areas</button>
            </form>

            <div class="shadcn-table-wrap">
                <table class="shadcn-table">
                    <thead>
                        <tr>
                            <th>Area (EN / BN)</th>
                            <th>Hierarchy (Upazila → District → Division)</th>
                            <th>Listings</th>
                            <th>Popular / Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($areas as $area)
                            <tr>
                                <td>
                                    <div class="font-semibold text-[#191C1E]">{{ $area->name_en }}</div>
                                    <div class="text-xs text-slate-500">{{ $area->name_bn }} • <span class="font-mono">{{ $area->slug }}</span></div>
                                </td>
                                <td class="text-xs text-slate-600">
                                    {{ $area->upazila?->name_en }} → {{ $area->district?->name_en }} → <strong>{{ $area->district?->division?->name_en }}</strong>
                                </td>
                                <td class="font-display-num font-semibold">{{ $area->properties_count }}</td>
                                <td>
                                    <div class="flex gap-1.5">
                                        @if ($area->is_popular)
                                            <span class="shadcn-badge badge-amber">Popular</span>
                                        @endif
                                        <span class="shadcn-badge {{ $area->is_active ? 'badge-emerald' : 'badge-red' }}">
                                            {{ $area->is_active ? 'Active' : 'Hidden' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="text-right">
                                    <div class="inline-flex gap-1.5">
                                        <form method="POST" action="{{ route('admin.taxonomy.areas.update', $area) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_popular" value="{{ $area->is_popular ? 0 : 1 }}">
                                            <button type="submit" class="shadcn-btn shadcn-btn-secondary text-xs">
                                                {{ $area->is_popular ? 'Unfeature' : 'Mark Popular' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.taxonomy.areas.update', $area) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $area->is_active ? 0 : 1 }}">
                                            <button type="submit" class="shadcn-btn shadcn-btn-secondary text-xs">
                                                {{ $area->is_active ? 'Hide' : 'Show' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>{{ $areas->links() }}</div>
        @endif

        {{-- Add Category Modal --}}
        <div x-cloak x-show="addCatOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="addCatOpen = false" class="shadcn-card w-full max-w-md p-6 space-y-4">
                <h3 class="font-display-num text-base font-bold">Add Property Category</h3>
                <form method="POST" action="{{ route('admin.taxonomy.categories.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Group Type</label>
                        <select name="group_type" class="shadcn-select" required>
                            <option value="residential">Residential</option>
                            <option value="commercial">Commercial</option>
                            <option value="land">Land</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Name (English)</label>
                        <input type="text" name="name_en" required class="shadcn-input" placeholder="e.g. Serviced Apartment">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Name (Bangla)</label>
                        <input type="text" name="name_bn" class="shadcn-input" placeholder="e.g. সার্ভিসড অ্যাপার্টমেন্ট">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Icon (Material)</label>
                            <input type="text" name="icon" value="apartment" class="shadcn-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Sort Order</label>
                            <input type="number" name="sort_order" value="20" class="shadcn-input">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addCatOpen = false" class="shadcn-btn shadcn-btn-secondary">Cancel</button>
                        <button type="submit" class="shadcn-btn shadcn-btn-primary">Create Category</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Add Area Modal --}}
        <div x-cloak x-show="addAreaOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="addAreaOpen = false" class="shadcn-card w-full max-w-md p-6 space-y-4">
                <h3 class="font-display-num text-base font-bold">Add Bangladesh Area</h3>
                <form method="POST" action="{{ route('admin.taxonomy.areas.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Upazila / Thana</label>
                        <select name="upazila_id" class="shadcn-select" required>
                            @foreach ($upazilas as $upazila)
                                <option value="{{ $upazila->id }}">{{ $upazila->name_en }} ({{ $upazila->district?->name_en }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Area Name (English)</label>
                        <input type="text" name="name_en" required class="shadcn-input" placeholder="e.g. Aftabnagar">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Area Name (Bangla)</label>
                        <input type="text" name="name_bn" required class="shadcn-input" placeholder="e.g. আফতাবনগর">
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="isPopularCheck" name="is_popular" value="1" class="rounded border-slate-300 text-[#00A859]">
                        <label for="isPopularCheck" class="text-xs font-medium text-slate-700">Feature as popular search area</label>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addAreaOpen = false" class="shadcn-btn shadcn-btn-secondary">Cancel</button>
                        <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Area</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
