@extends('layouts.admin')

@section('title', 'Super Admin Control Tower — FindMyProperties.xyz')
@section('page_title', 'Platform Intelligence Control Tower')
@section('page_subtitle', 'Real-time ecosystem analytics, financial governance & system health (Asia/Dhaka)')

@section('content')
<div class="space-y-6">
    <!-- 1. Global Date & Filter Controls -->
    <form method="GET" action="{{ route('admin.dashboard') }}" class="shadcn-card p-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">Reporting Window</label>
            <select name="range" class="h-9 px-3 rounded-lg border border-slate-200 text-sm bg-white">
                @foreach($presets as $key => $label)
                    <option value="{{ $key }}" @selected($filters['preset'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">Persona</label>
            <select name="persona" class="h-9 px-3 rounded-lg border border-slate-200 text-sm bg-white">
                <option value="">All Personas</option>
                <option value="buyer" @selected($filters['persona'] === 'buyer')>Buyer</option>
                <option value="seller" @selected($filters['persona'] === 'seller')>Seller</option>
                <option value="agent" @selected($filters['persona'] === 'agent')>Agent</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">Organization</label>
            <select name="organization_id" class="h-9 px-3 rounded-lg border border-slate-200 text-sm bg-white max-w-[180px]">
                <option value="">All Organizations</option>
                @foreach($organizations as $org)
                    <option value="{{ $org->id }}" @selected($filters['organization_id'] === $org->id)>{{ $org->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">Category</label>
            <select name="category_id" class="h-9 px-3 rounded-lg border border-slate-200 text-sm bg-white">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($filters['category_id'] === $cat->id)>{{ $cat->name_en }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="h-9 px-4 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">Apply Filters</button>
        <a href="{{ route('admin.api.export', request()->query()) }}" class="h-9 px-4 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-semibold inline-flex items-center gap-1.5 ml-auto">
            <span class="material-symbols-outlined text-[16px]">download</span>
            <span>Export CSV</span>
        </a>
    </form>

    <!-- 2. Top Platform KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="shadcn-card p-4">
            <div class="text-[11px] font-bold uppercase text-slate-400">Total Users</div>
            <div class="mt-1 font-display-num text-2xl font-bold">{{ number_format($kpis['total_users']) }}</div>
            <div class="mt-1 text-[11px] text-[#006D38] font-semibold">{{ number_format($kpis['active_users']) }} Active</div>
        </div>
        <div class="shadcn-card p-4">
            <div class="text-[11px] font-bold uppercase text-slate-400">Organizations</div>
            <div class="mt-1 font-display-num text-2xl font-bold">{{ number_format($kpis['total_organizations']) }}</div>
            <div class="mt-1 text-[11px] text-slate-500">{{ number_format($kpis['verified_organizations']) }} Verified</div>
        </div>
        <div class="shadcn-card p-4">
            <div class="text-[11px] font-bold uppercase text-slate-400">Properties</div>
            <div class="mt-1 font-display-num text-2xl font-bold">{{ number_format($kpis['total_properties']) }}</div>
            <div class="mt-1 text-[11px] text-[#F2A900] font-semibold">{{ number_format($kpis['pending_properties']) }} Pending</div>
        </div>
        <div class="shadcn-card p-4">
            <div class="text-[11px] font-bold uppercase text-slate-400">CRM Leads</div>
            <div class="mt-1 font-display-num text-2xl font-bold">{{ number_format($kpis['total_leads']) }}</div>
            <div class="mt-1 text-[11px] text-[#006D38] font-semibold">{{ number_format($kpis['converted_leads']) }} Converted</div>
        </div>
        <div class="shadcn-card p-4">
            <div class="text-[11px] font-bold uppercase text-slate-400">Platform Revenue</div>
            <div class="mt-1 font-display-num text-2xl font-bold text-[#006D38]">৳{{ number_format($charts['finance']['gross_revenue']) }}</div>
            <div class="mt-1 text-[11px] text-[#E01E26]">Rev: ৳{{ number_format($charts['finance']['reversed_amount']) }}</div>
        </div>
        <div class="shadcn-card p-4">
            <div class="text-[11px] font-bold uppercase text-slate-400">Native Ads CTR</div>
            <div class="mt-1 font-display-num text-2xl font-bold">{{ $charts['native_ads']['ctr'] }}%</div>
            <div class="mt-1 text-[11px] text-slate-500">{{ number_format($charts['native_ads']['impressions']) }} Impr / {{ number_format($charts['native_ads']['clicks']) }} Clicks</div>
        </div>
    </div>

    <!-- 3. Dynamic Analytics Charts (Chart.js) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 shadcn-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-sm font-bold text-[#191C1E]">Registrations & Traffic Events</h2>
                <span class="text-[11px] text-slate-400">{{ $filters['start']->format('d M') }} – {{ $filters['end']->format('d M Y') }}</span>
            </div>
            <div class="h-64"><canvas id="registrationsChart"></canvas></div>
        </div>
        <div class="lg:col-span-4 shadcn-card p-5">
            <h2 class="font-display text-sm font-bold text-[#191C1E] mb-4">Persona Distribution</h2>
            <div class="h-64"><canvas id="personaChart"></canvas></div>
        </div>
        <div class="lg:col-span-6 shadcn-card p-5">
            <h2 class="font-display text-sm font-bold text-[#191C1E] mb-4">CRM Lead Pipeline Funnel</h2>
            <div class="h-64"><canvas id="crmFunnelChart"></canvas></div>
        </div>
        <div class="lg:col-span-6 shadcn-card p-5">
            <h2 class="font-display text-sm font-bold text-[#191C1E] mb-4">Platform Revenue vs Commission Payables (BDT)</h2>
            <div class="h-64"><canvas id="financeChart"></canvas></div>
        </div>
    </div>

    <!-- 4. Operational Progress & System Health -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 shadcn-card p-5 space-y-4">
            <h2 class="font-display text-sm font-bold text-[#191C1E]">Operational Progress Indicators</h2>
            <div>
                <div class="flex justify-between text-xs font-semibold mb-1">
                    <span>Organization Verification Progress</span>
                    <span>{{ $charts['progress']['verified_orgs'] }} / {{ $charts['progress']['total_orgs'] }} ({{ $charts['progress']['org_verification_pct'] }}%)</span>
                </div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full bg-[#00A859]" style="width: {{ $charts['progress']['org_verification_pct'] }}%"></div></div>
            </div>
            <div>
                <div class="flex justify-between text-xs font-semibold mb-1">
                    <span>Deal Completion Progress</span>
                    <span>{{ $charts['progress']['completed_deals'] }} / {{ $charts['progress']['total_deals'] }} ({{ $charts['progress']['deal_completion_pct'] }}%)</span>
                </div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full bg-[#F2A900]" style="width: {{ $charts['progress']['deal_completion_pct'] }}%"></div></div>
            </div>
        </div>

        <div class="lg:col-span-6 shadcn-card p-5">
            <h2 class="font-display text-sm font-bold text-[#191C1E] mb-3">System Health & Queue Telemetry</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                <div class="rounded-lg bg-emerald-50/60 border border-emerald-200 p-3">
                    <div class="text-slate-500">Database</div>
                    <div class="font-bold text-[#006D38] mt-0.5">{{ $charts['system_health']['database'] }}</div>
                </div>
                <div class="rounded-lg bg-emerald-50/60 border border-emerald-200 p-3">
                    <div class="text-slate-500">Redis Cache/Queue</div>
                    <div class="font-bold text-[#006D38] mt-0.5">{{ $charts['system_health']['redis'] }}</div>
                </div>
                <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                    <div class="text-slate-500">Pending / Failed Jobs</div>
                    <div class="font-bold text-[#191C1E] mt-0.5">{{ $charts['system_health']['pending_jobs'] }} / {{ $charts['system_health']['failed_jobs'] }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chartsData = @json($charts);

    new Chart(document.getElementById('registrationsChart'), {
        type: 'line',
        data: {
            labels: chartsData.registrations.labels.length ? chartsData.registrations.labels : ['No registrations in range'],
            datasets: [{
                label: 'New Users',
                data: chartsData.registrations.values.length ? chartsData.registrations.values : [0],
                borderColor: '#00A859',
                backgroundColor: 'rgba(0, 168, 89, 0.12)',
                fill: true,
                tension: 0.35
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('personaChart'), {
        type: 'doughnut',
        data: {
            labels: chartsData.personas.labels,
            datasets: [{
                data: chartsData.personas.values,
                backgroundColor: ['#00A859', '#F2A900', '#191C1E']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('crmFunnelChart'), {
        type: 'bar',
        data: {
            labels: chartsData.crm_funnel.labels.length ? chartsData.crm_funnel.labels : ['No leads'],
            datasets: [{
                label: 'Leads',
                data: chartsData.crm_funnel.values.length ? chartsData.crm_funnel.values : [0],
                backgroundColor: '#00A859',
                borderRadius: 6
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('financeChart'), {
        type: 'bar',
        data: {
            labels: chartsData.finance.labels,
            datasets: [{
                label: 'Amount (BDT)',
                data: chartsData.finance.values,
                backgroundColor: ['#00A859', '#E01E26', '#F2A900', '#006D38', '#191C1E'],
                borderRadius: 6
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
</script>
@endpush
