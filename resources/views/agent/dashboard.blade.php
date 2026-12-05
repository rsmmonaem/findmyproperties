@extends('layouts.workspace')

@section('title', 'Agent Workspace — FindMyProperties.xyz')
@section('page_title', 'Agent & Broker Dashboard')
@section('page_subtitle', 'Manage private clients, smart buyer-property matches, seller agreements & commissions')

@section('content')
<div class="space-y-6">
    <!-- Top KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <span>Private Clients</span>
                <span class="material-symbols-outlined text-[18px] text-[#00A859]">group</span>
            </div>
            <div class="mt-2 font-display text-2xl font-bold text-[#191C1E] tabular-nums">{{ number_format($stats['customers']) }}</div>
            <a href="{{ route('agent.customers.index') }}" class="mt-2 inline-block text-xs font-semibold text-[#00A859] hover:underline">Manage Customers →</a>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <span>Smart Matches</span>
                <span class="material-symbols-outlined text-[18px] text-[#00A859]">auto_awesome</span>
            </div>
            <div class="mt-2 font-display text-2xl font-bold text-[#191C1E] tabular-nums">{{ number_format($stats['matches_count']) }}</div>
            <a href="{{ route('agent.matching.index') }}" class="mt-2 inline-block text-xs font-semibold text-[#00A859] hover:underline">View Matches →</a>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <span>Pending Commission</span>
                <span class="material-symbols-outlined text-[18px] text-[#F2A900]">hourglass_top</span>
            </div>
            <div class="mt-2 font-display text-2xl font-bold text-[#191C1E] tabular-nums">৳{{ number_format($stats['pending_commission']) }}</div>
            <span class="mt-2 inline-block text-xs text-slate-500">Approved: ৳{{ number_format($stats['approved_commission']) }}</span>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <span>Paid Commission</span>
                <span class="material-symbols-outlined text-[18px] text-[#00A859]">payments</span>
            </div>
            <div class="mt-2 font-display text-2xl font-bold text-[#006D38] tabular-nums">৳{{ number_format($stats['paid_commission']) }}</div>
            <a href="{{ route('agent.commissions.index') }}" class="mt-2 inline-block text-xs font-semibold text-[#00A859] hover:underline">Commission Ledger →</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Smart Matches -->
        <div class="lg:col-span-7 rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-base font-bold text-[#191C1E]">Top Buyer-Property Matches</h2>
                <a href="{{ route('agent.matching.index') }}" class="text-xs font-semibold text-[#00A859] hover:underline">Explore All →</a>
            </div>
            <div class="space-y-3">
                @forelse($topMatches as $match)
                    <div class="rounded-lg border border-slate-200 p-3.5 hover:border-[#00A859]/50 transition-colors">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-sm font-bold text-[#191C1E]">{{ $match['property']->title ?? 'Property' }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Matches Requirement: <span class="font-semibold text-slate-700">{{ $match['requirement']->title ?? 'Buyer Requirement' }}</span>
                                </div>
                            </div>
                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-emerald-50 text-[#006D38] border border-emerald-200 text-xs font-bold tabular-nums">
                                {{ $match['score'] }}% Match
                            </span>
                        </div>
                        @if(!empty($match['factors']))
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach($match['factors'] as $factor)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-[11px] text-slate-600">{{ $factor }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-center py-8 text-sm text-slate-500">No high-score matches found yet. Check back as new buyer requirements are published.</div>
                @endforelse
            </div>
        </div>

        <!-- Recent Customers & Deals -->
        <div class="lg:col-span-5 space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-display text-base font-bold text-[#191C1E]">Recent Private Clients</h2>
                    <a href="{{ route('agent.customers.index') }}" class="text-xs font-semibold text-[#00A859] hover:underline">View All →</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentCustomers as $cust)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="text-sm font-semibold text-[#191C1E]">{{ $cust->name }}</div>
                                <div class="text-xs text-slate-500">{{ ucfirst($cust->customer_type) }} • {{ $cust->preferredArea->name_en ?? 'Flexible Area' }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">{{ ucfirst($cust->status) }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-xs text-slate-500">No private clients added yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-display text-base font-bold text-[#191C1E]">Recent Deals</h2>
                    <a href="{{ route('agent.commissions.index') }}" class="text-xs font-semibold text-[#00A859] hover:underline">Deals & Ledger →</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentDeals as $deal)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="text-sm font-semibold text-[#191C1E]">{{ $deal->deal_code }}</div>
                                <div class="text-xs text-slate-500">{{ $deal->organization->name ?? 'Seller Org' }} • ৳{{ number_format($deal->transaction_amount) }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-[#006D38]">{{ ucfirst($deal->status) }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-xs text-slate-500">No deals recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
