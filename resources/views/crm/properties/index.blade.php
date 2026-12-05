@extends('layouts.workspace')

@section('title', 'Properties — Seller CRM')
@section('page_title', 'Organization Properties')
@section('page_subtitle', $organization->name.' · Manage, edit & submit verified listings')

@section('header_actions')
    @if($member->hasPermission('listings.create'))
        <a href="{{ route('crm.properties.create') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold shadow-xs transition-all active:scale-[0.98]">
            <span class="material-symbols-outlined text-[17px]">add</span>
            <span>Add Property</span>
        </a>
    @endif
@endsection

@section('content')
<div class="space-y-5">
    {{-- Status Tabs & Filter Bar --}}
    <div class="rounded-xl border border-slate-200/90 bg-white p-4 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $statuses = [
                    'all' => 'All',
                    'published' => 'Published',
                    'pending_review' => 'Pending Review',
                    'draft' => 'Draft',
                    'paused' => 'Paused',
                    'sold' => 'Sold',
                    'rented' => 'Rented',
                ];
            @endphp
            @foreach($statuses as $key => $label)
                @php
                    $count = $key === 'all' ? $statusCounts->sum() : ($statusCounts[$key] ?? 0);
                @endphp
                <a
                    href="{{ route('crm.properties.index', array_merge(request()->except('page'), ['status' => $key])) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $activeStatus === $key ? 'bg-[#00A859] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                >
                    <span>{{ $label }}</span>
                    <span class="tabular-nums opacity-85">({{ $count }})</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('crm.properties.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="status" value="{{ $activeStatus }}">
            <input
                name="search"
                type="text"
                value="{{ $search }}"
                placeholder="Search title, FMP reference code, or address..."
                class="flex-1 h-10 rounded-lg border border-slate-300 bg-white px-3.5 text-sm focus:border-[#00A859] focus:outline-none"
            >
            <select name="intent" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                <option value="">All Intents</option>
                <option value="sell" @selected($intent === 'sell')>For Sale</option>
                <option value="rent" @selected($intent === 'rent')>For Rent</option>
                <option value="lease" @selected($intent === 'lease')>Commercial Lease</option>
            </select>
            <button type="submit" class="h-10 px-4 rounded-lg bg-[#191C1E] hover:bg-slate-800 text-white text-xs font-semibold">
                Filter
            </button>
        </form>
    </div>

    {{-- Properties Grid / Table --}}
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Property</th>
                        <th class="px-5 py-3">Category & Specs</th>
                        <th class="px-5 py-3">Asking Price</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Verification</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($properties as $property)
                        @php
                            $thumb = $property->media->firstWhere('is_primary', true) ?? $property->media->first();
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-14 h-11 rounded-lg bg-slate-100 overflow-hidden shrink-0">
                                        @if($thumb)
                                            <img src="{{ $thumb->path }}" alt="{{ $property->title }}" class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-slate-400">
                                                <span class="material-symbols-outlined text-[20px]">apartment</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <span class="text-[10px] font-mono font-bold text-[#006D38]">{{ $property->reference_code }}</span>
                                        <p class="font-semibold text-[#191C1E] line-clamp-1">{{ $property->title }}</p>
                                        <p class="text-slate-500">{{ $property->area?->name_en }}, {{ $property->area?->district?->name_en }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">
                                <p class="font-medium text-[#191C1E]">{{ $property->category?->name_en }} ({{ ucfirst($property->intent) }})</p>
                                <p class="tabular-nums">{{ number_format((float) $property->size_value) }} {{ $property->size_unit }} @if($property->bedrooms) · {{ $property->bedrooms }} Bed @endif</p>
                            </td>
                            <td class="px-5 py-3.5 font-display font-bold text-[#00A859] tabular-nums">
                                ৳{{ number_format($property->asking_price) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $property->status === 'published' ? 'bg-emerald-50 text-[#006D38]' : ($property->status === 'pending_review' ? 'bg-amber-50 text-[#7F5700]' : 'bg-slate-100 text-slate-600') }}">
                                    {{ str_replace('_', ' ', ucfirst($property->status)) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $property->verification_status === 'verified' ? 'bg-emerald-50 text-[#006D38] border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($property->verification_status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2">
                                @if($member->hasPermission('listings.create'))
                                    <a href="{{ route('crm.properties.edit', $property) }}" class="font-semibold text-[#00A859] hover:text-[#006D38]">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500">
                                No properties match the selected filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($properties->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $properties->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
