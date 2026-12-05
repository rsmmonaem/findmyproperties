@extends('layouts.workspace')

@section('title', 'Buyer Workspace — findmyproperties.xyz')
@section('page_title', 'Buyer Workspace')
@section('page_subtitle', 'Track saved properties, seller enquiry progress, and published buying requirements.')

@section('content')
<div x-data="{ showReqForm: false }" class="space-y-6">
    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4" data-motion-hero>
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Saved Properties</span>
                <span class="material-symbols-outlined text-[#E01E26] text-[20px]">favorite</span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#191C1E]">{{ $savedProperties->count() }}</p>
            <p class="text-xs text-slate-500 mt-1">Shortlisted homes & commercial assets</p>
        </div>

        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Submitted Enquiries</span>
                <span class="material-symbols-outlined text-[#00A859] text-[20px]">mail</span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#191C1E]">{{ $enquiries->count() }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $enquiries->where('status', 'open')->count() }} active discussions with sellers</p>
        </div>

        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Buyer Requirements</span>
                <span class="material-symbols-outlined text-[#F2A900] text-[20px]">manage_search</span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#191C1E]">{{ $requirements->count() }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $requirements->where('status', 'active')->count() }} active for smart agent matching</p>
        </div>
    </div>

    {{-- Publish Requirement Toggle + Form --}}
    <section id="requirements" class="rounded-xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden" data-motion-reveal>
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-base font-bold text-[#191C1E]">Published Buyer Requirements</h2>
                <p class="text-xs text-slate-500">Publish what you want to buy or rent with strict privacy controls and receive automated verified property matches.</p>
            </div>
            <button
                type="button"
                @click="showReqForm = !showReqForm"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold transition-all active:scale-[0.98]"
            >
                <span class="material-symbols-outlined text-[17px]" x-text="showReqForm ? 'close' : 'add'">add</span>
                <span x-text="showReqForm ? 'Close Form' : 'Post Buyer Requirement'">Post Buyer Requirement</span>
            </button>
        </div>

        <form
            x-show="showReqForm"
            x-transition
            method="POST"
            action="{{ route('buyer.requirements.store') }}"
            class="p-5 bg-[#F8F9FC] border-b border-slate-200/80 space-y-4"
            style="display: none;"
        >
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Requirement Headline</label>
                    <input name="title" type="text" required placeholder="e.g. Ready 3-Bed Family Flat in Uttara Sector 11" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Intent</label>
                    <select name="intent" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        <option value="buy">Buy</option>
                        <option value="rent">Rent</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Property Category</label>
                    <select name="category_id" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        <option value="">Any Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name_en }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Preferred Area</label>
                    <select name="area_id" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        <option value="">Any Area</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name_en }} ({{ $area->district?->name_en }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">District</label>
                    <select name="district_id" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        <option value="">Auto from Area</option>
                        @foreach($districts as $district)
                            <option value="{{ $district->id }}">{{ $district->name_en }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Min Budget (BDT)</label>
                    <input name="budget_min" type="number" min="0" placeholder="8000000" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Max Budget (BDT) *</label>
                    <input name="budget_max" type="number" min="1" required placeholder="15000000" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Min Bedrooms</label>
                    <input name="min_bedrooms" type="number" min="0" placeholder="3" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Min Size (sqft)</label>
                    <input name="min_size_sqft" type="number" step="0.01" placeholder="1500" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Privacy Level</label>
                    <select name="privacy_level" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        <option value="anonymized_public">Anonymized Public (Recommended)</option>
                        <option value="agents_only">Verified Agents Only</option>
                        <option value="verified_sellers">Verified Sellers Only</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Urgency</label>
                    <select name="urgency" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        <option value="normal">Normal</option>
                        <option value="within_1_month">Within 1 Month</option>
                        <option value="within_3_months">Within 3 Months</option>
                        <option value="urgent">Urgent</option>
                        <option value="immediate">Immediate</option>
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Detailed Notes</label>
                    <textarea name="description" rows="2" placeholder="Describe preferred road, parking, RAJUK approval, or payment terms..." class="w-full rounded-lg border border-slate-300 bg-white p-3 text-sm focus:border-[#00A859] focus:outline-none"></textarea>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold transition-all active:scale-[0.98]">
                    Publish Requirement
                </button>
            </div>
        </form>

        <div class="divide-y divide-slate-100">
            @forelse($requirements as $req)
                <div class="p-5 space-y-3">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-mono font-bold text-[#006D38] bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">{{ $req->reference_code }}</span>
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $req->status === 'active' ? 'bg-emerald-50 text-[#006D38]' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($req->status) }}</span>
                                <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-amber-50 text-[#7F5700] border border-amber-200">{{ str_replace('_', ' ', ucfirst($req->privacy_level)) }}</span>
                            </div>
                            <h3 class="mt-2 font-display text-sm sm:text-base font-bold text-[#191C1E]">{{ $req->title }}</h3>
                            <p class="mt-1 text-xs text-slate-600">
                                {{ ucfirst($req->intent) }} · {{ $req->category?->name_en ?? 'Any Type' }} · {{ $req->area?->name_en ?? $req->district?->name_en ?? 'Bangladesh' }} ·
                                Budget: <strong class="tabular-nums">৳{{ number_format((int) ($req->budget_min ?? 0)) }} – ৳{{ number_format((int) $req->budget_max) }}</strong>
                            </p>
                        </div>

                        <form method="POST" action="{{ route('buyer.requirements.update', $req) }}" class="flex items-center gap-2 shrink-0">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="h-8 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium">
                                <option value="active" @selected($req->status === 'active')>Active</option>
                                <option value="paused" @selected($req->status === 'paused')>Paused</option>
                                <option value="fulfilled" @selected($req->status === 'fulfilled')>Fulfilled</option>
                            </select>
                            <button type="submit" class="h-8 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                                Update
                            </button>
                        </form>
                    </div>

                    @if(!empty($requirementMatches[$req->id]) && $requirementMatches[$req->id]->isNotEmpty())
                        <div class="rounded-lg bg-[#F8F9FC] border border-slate-200/80 p-3">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">Smart Verified Matches</p>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                                @foreach($requirementMatches[$req->id] as $match)
                                    <div class="rounded-lg bg-white border border-slate-200/80 p-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-[#006D38] border border-emerald-200 tabular-nums">{{ $match['score'] }}% Match</span>
                                            <span class="text-[11px] text-slate-500">{{ $match['property']->area?->name_en }}</span>
                                        </div>
                                        <p class="mt-1.5 text-xs font-semibold text-[#191C1E] line-clamp-1">{{ $match['property']->title }}</p>
                                        <p class="mt-0.5 text-xs font-bold text-[#00A859] tabular-nums">৳{{ number_format($match['property']->asking_price) }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">
                    No buyer requirements published yet. Click <strong>Post Buyer Requirement</strong> to attract verified property matches.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Saved Properties --}}
    <section id="saved" class="rounded-xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden" data-motion-reveal>
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Saved Properties</h2>
            <p class="text-xs text-slate-500">Your shortlisted listings across Bangladesh.</p>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($savedProperties as $saved)
                @php
                    $prop = $saved->property;
                    $primaryMedia = $prop?->media->firstWhere('is_primary', true) ?? $prop?->media->first();
                @endphp
                @if($prop)
                    <div class="rounded-xl border border-slate-200/90 bg-white overflow-hidden flex flex-col justify-between shadow-2xs hover:-translate-y-0.5 transition-transform">
                        <div>
                            <div class="h-40 bg-slate-100 relative overflow-hidden">
                                @if($primaryMedia)
                                    <img src="{{ $primaryMedia->path }}" alt="{{ $prop->title }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-slate-400">
                                        <span class="material-symbols-outlined text-[36px]">apartment</span>
                                    </div>
                                @endif
                                <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white/95 text-[#006D38] shadow-xs">
                                    {{ $prop->reference_code }}
                                </span>
                            </div>
                            <div class="p-4">
                                <p class="font-display text-base font-bold text-[#00A859] tabular-nums">৳{{ number_format($prop->asking_price) }}</p>
                                <h3 class="mt-1 text-sm font-semibold text-[#191C1E] line-clamp-2">{{ $prop->title }}</h3>
                                <p class="mt-1 text-xs text-slate-500">{{ $prop->area?->name_en }}, {{ $prop->area?->district?->name_en }}</p>
                                @if($saved->notes)
                                    <p class="mt-2 text-xs text-slate-600 bg-slate-50 rounded-lg px-2.5 py-1.5">{{ $saved->notes }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="px-4 py-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span class="text-slate-500">{{ $prop->size_value }} {{ $prop->size_unit }}</span>
                            <form method="POST" action="{{ route('buyer.saved.destroy', $saved) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-semibold text-[#E01E26] hover:underline">Remove</button>
                            </form>
                        </div>
                    </div>
                @endif
            @empty
                <div class="col-span-full py-8 text-center text-sm text-slate-500">
                    You have not saved any properties yet.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Submitted Enquiries --}}
    <section id="enquiries" class="rounded-xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden" data-motion-reveal>
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Submitted Enquiries & Visit Schedule</h2>
            <p class="text-xs text-slate-500">Live status synced directly from each verified seller's CRM pipeline.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Property</th>
                        <th class="px-5 py-3">Seller Organization</th>
                        <th class="px-5 py-3">CRM Stage</th>
                        <th class="px-5 py-3">Enquiry Message</th>
                        <th class="px-5 py-3">Appointments</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($enquiries as $enquiry)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-[#191C1E]">{{ $enquiry->property?->title ?? 'General Enquiry' }}</p>
                                <p class="text-slate-500">{{ $enquiry->property?->area?->name_en }} · {{ $enquiry->created_at?->format('M d, Y') }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-700">
                                {{ $enquiry->organization?->name ?? 'Seller' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-800">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $enquiry->stage?->color_hex ?? '#00A859' }}"></span>
                                    {{ $enquiry->stage?->name ?? ucfirst($enquiry->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 max-w-xs text-slate-600">
                                <p class="line-clamp-2">{{ $enquiry->message }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($enquiry->appointments->isNotEmpty())
                                    @foreach($enquiry->appointments as $appt)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-[#006D38]">
                                            {{ $appt->scheduled_at->format('M d, h:i A') }}
                                        </span>
                                    @endforeach
                                @else
                                    <span class="text-slate-400">Pending schedule</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">No enquiries submitted yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
