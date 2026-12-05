@extends('layouts.workspace')

@section('title', 'Seller CRM Dashboard — findmyproperties.xyz')
@section('page_title', 'Seller CRM Dashboard')
@section('page_subtitle', $organization->name.' · Real-time tenant metrics & call queue')

@section('header_actions')
    @if($member->hasPermission('listings.create'))
        <a href="{{ route('crm.properties.create') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold shadow-xs transition-all active:scale-[0.98]">
            <span class="material-symbols-outlined text-[17px]">add</span>
            <span class="hidden sm:inline">Post Property</span>
        </a>
    @endif
@endsection

@section('content')
<div class="space-y-6">
    @if($metrics['scope_mode'] === 'assigned_only')
        <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 flex items-center gap-2 text-xs text-[#7F5700]">
            <span class="material-symbols-outlined text-[18px]">info</span>
            <span>Lead and call metrics reflect leads assigned to you (<strong>{{ $member->role?->name }}</strong> scope).</span>
        </div>
    @endif

    {{-- Top 4 Primary KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4" data-motion-hero>
        {{-- Properties Card --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Properties</span>
                <span class="p-1.5 rounded-lg bg-emerald-50 text-[#00A859]">
                    <span class="material-symbols-outlined text-[19px]">apartment</span>
                </span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#191C1E]">{{ $metrics['properties']['total'] }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px]">
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#006D38] font-semibold tabular-nums">{{ $metrics['properties']['published'] }} Published</span>
                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-[#7F5700] font-semibold tabular-nums">{{ $metrics['properties']['pending'] }} Pending</span>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold tabular-nums">{{ $metrics['properties']['draft'] }} Draft</span>
            </div>
        </div>

        {{-- Leads Card --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Leads</span>
                <span class="p-1.5 rounded-lg bg-amber-50 text-[#F2A900]">
                    <span class="material-symbols-outlined text-[19px]">groups</span>
                </span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#191C1E]">{{ $metrics['leads']['total'] }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px]">
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#006D38] font-semibold tabular-nums">{{ $metrics['leads']['new'] }} New</span>
                <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 font-semibold tabular-nums">{{ $metrics['leads']['converted'] }} Converted</span>
                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-[#B8141B] font-semibold tabular-nums">{{ $metrics['leads']['lost'] }} Lost</span>
            </div>
        </div>

        {{-- Calls Queue Card --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Calls Queue</span>
                <span class="p-1.5 rounded-lg bg-rose-50 text-[#E01E26]">
                    <span class="material-symbols-outlined text-[19px]">call</span>
                </span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#191C1E]">{{ $metrics['calls']['todays'] + $metrics['calls']['pending'] }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px]">
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#006D38] font-semibold tabular-nums">{{ $metrics['calls']['todays'] }} Today</span>
                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-[#7F5700] font-semibold tabular-nums">{{ $metrics['calls']['pending'] }} Pending</span>
                <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 font-semibold tabular-nums">{{ $metrics['calls']['tomorrows'] }} Tomorrow</span>
                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-[#E01E26] font-bold tabular-nums">{{ $metrics['calls']['overdue'] }} Overdue</span>
            </div>
        </div>

        {{-- Conversion Rate Card --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Conversion Rate</span>
                <span class="p-1.5 rounded-lg bg-emerald-50 text-[#006D38]">
                    <span class="material-symbols-outlined text-[19px]">trending_up</span>
                </span>
            </div>
            <p class="mt-2 font-display text-3xl font-bold tabular-nums text-[#00A859]">{{ number_format($metrics['leads']['conversion_rate'], 1) }}%</p>
            <p class="mt-3 text-xs text-slate-500 tabular-nums">
                {{ $metrics['leads']['converted'] }} converted out of {{ $metrics['leads']['total'] }} leads · {{ $metrics['calls']['completed'] }} calls completed
            </p>
        </div>
    </div>

    {{-- Pipeline Funnel + Call Queue Quick Links --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6" data-motion-reveal>
        <div class="lg:col-span-7 rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-display text-base font-bold text-[#191C1E]">Lead Pipeline Breakdown</h2>
                    <p class="text-xs text-slate-500">Live distribution across CRM stages</p>
                </div>
                <a href="{{ route('crm.leads.index') }}" class="text-xs font-semibold text-[#00A859] hover:text-[#006D38]">Open Pipeline →</a>
            </div>

            <div class="space-y-3">
                @php $maxStage = max(1, (int) $metrics['pipeline_funnel']->max('count')); @endphp
                @foreach($metrics['pipeline_funnel'] as $stage)
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-700 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $stage['color_hex'] }}"></span>
                                {{ $stage['name'] }}
                            </span>
                            <span class="font-bold tabular-nums text-[#191C1E]">{{ $stage['count'] }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all duration-500"
                                style="width: {{ min(100, round(($stage['count'] / $maxStage) * 100)) }}%; background-color: {{ $stage['color_hex'] }}"
                            ></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Call & Follow-up Desk --}}
        <div class="lg:col-span-5 rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs flex flex-col justify-between space-y-5">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="font-display text-base font-bold text-[#191C1E]">Call & Visit Desk</h2>
                        <p class="text-xs text-slate-500">Jump directly into priority queues</p>
                    </div>
                    <a href="{{ route('crm.calls.index') }}" class="text-xs font-semibold text-[#00A859] hover:text-[#006D38]">Call Console →</a>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <a href="{{ route('crm.calls.index', ['tab' => 'todays']) }}" class="rounded-lg border border-slate-200 p-3 hover:border-[#00A859] hover:bg-emerald-50/40 transition-colors">
                        <p class="text-[11px] font-semibold text-slate-500">Today's Calls</p>
                        <p class="mt-1 font-display text-xl font-bold tabular-nums text-[#191C1E]">{{ $metrics['calls']['todays'] }}</p>
                    </a>
                    <a href="{{ route('crm.calls.index', ['tab' => 'overdue']) }}" class="rounded-lg border border-rose-200 bg-rose-50/40 p-3 hover:border-[#E01E26] transition-colors">
                        <p class="text-[11px] font-semibold text-[#B8141B]">Overdue Calls</p>
                        <p class="mt-1 font-display text-xl font-bold tabular-nums text-[#E01E26]">{{ $metrics['calls']['overdue'] }}</p>
                    </a>
                    <a href="{{ route('crm.calls.index', ['tab' => 'pending']) }}" class="rounded-lg border border-amber-200 bg-amber-50/40 p-3 hover:border-[#F2A900] transition-colors">
                        <p class="text-[11px] font-semibold text-[#7F5700]">Pending Callbacks</p>
                        <p class="mt-1 font-display text-xl font-bold tabular-nums text-[#7F5700]">{{ $metrics['calls']['pending'] }}</p>
                    </a>
                    <a href="{{ route('crm.calls.index', ['tab' => 'tomorrows']) }}" class="rounded-lg border border-slate-200 p-3 hover:border-[#00A859] hover:bg-slate-50 transition-colors">
                        <p class="text-[11px] font-semibold text-slate-500">Tomorrow's Calls</p>
                        <p class="mt-1 font-display text-xl font-bold tabular-nums text-[#191C1E]">{{ $metrics['calls']['tomorrows'] }}</p>
                    </a>
                </div>
            </div>

            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Upcoming Appointments</p>
                <div class="space-y-2">
                    @forelse($metrics['upcoming_appointments'] as $appt)
                        <div class="rounded-lg border border-slate-100 bg-[#F8F9FC] px-3 py-2 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-semibold text-[#191C1E] truncate">{{ $appt->lead?->customer_name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ str_replace('_', ' ', ucfirst($appt->type)) }} · {{ $appt->location }}</p>
                            </div>
                            <span class="shrink-0 text-[11px] font-bold text-[#006D38] tabular-nums">{{ $appt->scheduled_at->format('M d, h:i A') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No upcoming visits scheduled.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Leads Table --}}
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden" data-motion-reveal>
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="font-display text-base font-bold text-[#191C1E]">Recent Leads</h2>
                <p class="text-xs text-slate-500">Latest buyer enquiries in {{ $organization->name }}</p>
            </div>
            <a href="{{ route('crm.leads.index') }}" class="text-xs font-semibold text-[#00A859] hover:text-[#006D38]">View all →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Property</th>
                        <th class="px-5 py-3">Stage</th>
                        <th class="px-5 py-3">Priority</th>
                        <th class="px-5 py-3">Assigned To</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($metrics['recent_leads'] as $lead)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-[#191C1E]">{{ $lead->customer_name }}</p>
                                <p class="text-slate-500">{{ $lead->customer_phone }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-700">
                                <p class="font-medium line-clamp-1">{{ $lead->property?->title ?? 'General' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $lead->property?->area?->name_en }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-800">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $lead->stage?->color_hex ?? '#00A859' }}"></span>
                                    {{ $lead->stage?->name }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $lead->priority === 'urgent' ? 'bg-rose-50 text-[#E01E26]' : ($lead->priority === 'high' ? 'bg-amber-50 text-[#7F5700]' : 'bg-slate-100 text-slate-600') }}">
                                    {{ ucfirst($lead->priority) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $lead->assignedEmployee?->user?->name ?? 'Unassigned' }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('crm.leads.show', $lead) }}" class="font-semibold text-[#00A859] hover:text-[#006D38]">Inspect →</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">No leads captured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
