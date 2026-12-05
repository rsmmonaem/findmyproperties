@extends('layouts.admin')

@section('title', 'Listing Moderation — findmyproperties.xyz')
@section('page_title', 'Listing Moderation Queue')
@section('page_subtitle', 'Approve, reject, or pause properties with immutable ListingStatusHistory & AuditLog trails.')

@section('content')
    <div x-data="{
        rejectModalOpen: false,
        rejectActionUrl: '',
        rejectTitle: '',
        aiModalOpen: false,
        aiLoading: false,
        aiError: '',
        aiData: null,
        openRejectModal(url, title) {
            this.rejectActionUrl = url;
            this.rejectTitle = title;
            this.rejectModalOpen = true;
        },
        async runAiQualityCheck(propertyId) {
            this.aiModalOpen = true;
            this.aiLoading = true;
            this.aiError = '';
            this.aiData = null;
            try {
                const res = await fetch('{{ route('api.ai.suggest') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ type: 'listing_quality', property_id: propertyId })
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.message || 'Failed to generate AI suggestions');
                this.aiData = json.suggestion;
            } catch (e) {
                this.aiError = e.message || 'AI quality check unavailable.';
            } finally {
                this.aiLoading = false;
            }
        }
    }" class="space-y-5">

        {{-- Status Quick Filter Pills --}}
        <div class="flex flex-wrap items-center gap-2">
            @php
                $statuses = ['' => 'All', 'pending_review' => 'Pending Review', 'published' => 'Published', 'paused' => 'Paused', 'rejected' => 'Rejected', 'draft' => 'Draft'];
            @endphp
            @foreach ($statuses as $key => $label)
                @php $count = $key === '' ? array_sum($statusCounts) : ($statusCounts[$key] ?? 0); @endphp
                <a
                    href="{{ route('admin.listings.index', array_filter(['status' => $key, 'q' => $filters['q']])) }}"
                    class="shadcn-badge {{ $filters['status'] === $key ? 'bg-[#00A859] text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}"
                >
                    {{ $label }} ({{ $count }})
                </a>
            @endforeach
        </div>

        {{-- Search & Filters --}}
        <form method="GET" action="{{ route('admin.listings.index') }}" class="shadcn-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search title, reference, slug..." class="shadcn-input lg:col-span-2">
            <select name="status" class="shadcn-select">
                <option value="">All Statuses</option>
                @foreach (['pending_review', 'published', 'paused', 'rejected', 'draft', 'sold', 'rented', 'archived'] as $st)
                    <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
            <select name="verification_status" class="shadcn-select">
                <option value="">All Verifications</option>
                @foreach (['pending', 'verified', 'rejected'] as $vs)
                    <option value="{{ $vs }}" @selected($filters['verification_status'] === $vs)>KYC: {{ ucfirst($vs) }}</option>
                @endforeach
            </select>
            <div class="flex items-center gap-2">
                <button type="submit" class="shadcn-btn shadcn-btn-primary w-full">Filter</button>
                <a href="{{ route('admin.listings.index') }}" class="shadcn-btn shadcn-btn-secondary">Reset</a>
            </div>
        </form>

        {{-- Data Table --}}
        <div class="shadcn-table-wrap">
            <table class="shadcn-table">
                <thead>
                    <tr>
                        <th>Property</th>
                        <th>Organization / Owner</th>
                        <th>Location & Price</th>
                        <th>Status & Verification</th>
                        <th>Docs / Leads</th>
                        <th class="text-right">Moderation Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($properties as $property)
                        <tr>
                            <td class="max-w-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-slate-500">{{ $property->reference_code }}</span>
                                    <span class="shadcn-badge badge-slate">{{ strtoupper($property->intent) }}</span>
                                    @if ($property->is_rajuk_approved)
                                        <span class="shadcn-badge badge-emerald">RAJUK</span>
                                    @endif
                                </div>
                                <div class="mt-1 font-semibold text-[#191C1E] line-clamp-1">{{ $property->title }}</div>
                                <div class="text-xs text-slate-500">{{ $property->category?->name_en }} • {{ number_format((float) $property->size_value) }} {{ $property->size_unit }}</div>
                            </td>
                            <td>
                                <div class="font-medium text-[#191C1E]">{{ $property->organization?->name ?? 'Independent' }}</div>
                                <div class="text-xs text-slate-500">{{ $property->creator?->name }}</div>
                            </td>
                            <td>
                                <div class="font-display-num font-bold text-[#191C1E]">৳{{ number_format($property->asking_price) }}</div>
                                <div class="text-xs text-slate-500">{{ $property->area?->name_en }}, {{ $property->area?->district?->name_en }}</div>
                            </td>
                            <td>
                                @php
                                    $statusBadge = match($property->status) {
                                        'published' => 'badge-emerald',
                                        'pending_review' => 'badge-amber',
                                        'rejected' => 'badge-red',
                                        'paused' => 'badge-blue',
                                        default => 'badge-slate',
                                    };
                                    $verBadge = match($property->verification_status) {
                                        'verified' => 'badge-emerald',
                                        'rejected' => 'badge-red',
                                        default => 'badge-amber',
                                    };
                                @endphp
                                <div class="flex flex-col gap-1 items-start">
                                    <span class="shadcn-badge {{ $statusBadge }}">{{ ucfirst(str_replace('_', ' ', $property->status)) }}</span>
                                    <span class="shadcn-badge {{ $verBadge }}">Doc: {{ ucfirst($property->verification_status) }}</span>
                                </div>
                            </td>
                            <td class="text-xs text-slate-600 font-display-num">
                                <div>{{ $property->documents_count }} docs</div>
                                <div>{{ $property->leads_count }} leads</div>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        @click="runAiQualityCheck('{{ $property->id }}')"
                                        class="shadcn-btn shadcn-btn-secondary text-xs px-2.5 py-1"
                                        title="Run AI Quality Audit (Human Approval Only)"
                                    >
                                        <span class="material-symbols-outlined text-[15px] text-[#00A859]">auto_awesome</span>
                                        <span>AI Check</span>
                                    </button>

                                    @if ($property->status !== 'published')
                                        <form method="POST" action="{{ route('admin.listings.moderate', $property) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary text-xs px-2.5 py-1">Approve</button>
                                        </form>
                                    @endif

                                    @if ($property->status !== 'paused')
                                        <form method="POST" action="{{ route('admin.listings.moderate', $property) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="pause">
                                            <button type="submit" class="shadcn-btn shadcn-btn-amber text-xs px-2.5 py-1">Pause</button>
                                        </form>
                                    @endif

                                    @if ($property->status !== 'rejected')
                                        <button
                                            type="button"
                                            @click="openRejectModal('{{ route('admin.listings.moderate', $property) }}', @js($property->title))"
                                            class="shadcn-btn shadcn-btn-danger text-xs px-2.5 py-1"
                                        >
                                            Reject
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-slate-500">
                                No properties match the selected moderation filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $properties->links() }}
        </div>

        {{-- Reject Reason Modal --}}
        <div x-cloak x-show="rejectModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="rejectModalOpen = false" class="shadcn-card w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-display-num text-base font-bold text-[#191C1E]">Reject Property Listing</h3>
                    <button type="button" @click="rejectModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
                <p class="text-xs text-slate-600">Provide a clear moderation reason for <strong x-text="rejectTitle"></strong>. This is recorded in ListingStatusHistory and AuditLog.</p>
                <form method="POST" :action="rejectActionUrl" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="action" value="reject">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Moderation Reason</label>
                        <textarea name="reason" rows="3" required placeholder="e.g., Missing title deed proof or duplicate address." class="shadcn-textarea"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="rejectModalOpen = false" class="shadcn-btn shadcn-btn-secondary">Cancel</button>
                        <button type="submit" class="shadcn-btn shadcn-btn-danger">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- AI Listing Quality Drawer/Modal --}}
        <div x-cloak x-show="aiModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="aiModalOpen = false" class="shadcn-card w-full max-w-lg p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#00A859]">auto_awesome</span>
                        <h3 class="font-display-num text-base font-bold text-[#191C1E]">AI Listing Quality Advisory</h3>
                    </div>
                    <button type="button" @click="aiModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <template x-if="aiLoading">
                    <div class="py-8 text-center text-sm text-slate-500">Evaluating listing completeness & quality signals...</div>
                </template>

                <template x-if="aiError">
                    <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-xs text-red-700" x-text="aiError"></div>
                </template>

                <template x-if="aiData && !aiLoading">
                    <div class="space-y-4 text-sm">
                        <div class="flex items-center justify-between rounded-lg bg-slate-50 border border-slate-200 p-3">
                            <div>
                                <div class="text-xs text-slate-500">Quality Score</div>
                                <div class="font-display-num text-2xl font-bold text-[#006D38]">
                                    <span x-text="aiData.quality_score"></span>/100 (Grade <span x-text="aiData.grade"></span>)
                                </div>
                            </div>
                            <span class="shadcn-badge badge-amber">Human Approval Only</span>
                        </div>

                        <div x-show="aiData.strengths && aiData.strengths.length">
                            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Strengths</div>
                            <ul class="space-y-1 text-xs text-emerald-800">
                                <template x-for="s in aiData.strengths" :key="s">
                                    <li class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[14px] text-[#00A859]">check_circle</span>
                                        <span x-text="s"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div x-show="aiData.suggestions && aiData.suggestions.length">
                            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Recommendations</div>
                            <ul class="space-y-1.5 text-xs text-slate-700 list-disc pl-4">
                                <template x-for="item in aiData.suggestions" :key="item">
                                    <li x-text="item"></li>
                                </template>
                            </ul>
                        </div>

                        <div class="rounded-lg bg-slate-50 p-3 text-xs">
                            <span class="font-semibold text-slate-600">Suggested Title: </span>
                            <span class="text-[#191C1E]" x-text="aiData.suggested_title_improvements"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endsection
