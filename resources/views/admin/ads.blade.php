@extends('layouts.admin')

@section('title', 'Native Ad Approvals — findmyproperties.xyz')
@section('page_title', 'Internal Native Advertising Oversight')
@section('page_subtitle', 'Zero Google AdSense. Moderate internal featured properties, promoted sellers, and sponsored agents.')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                @foreach (['' => 'All', 'pending' => 'Pending Approval', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                    @php $cnt = $key === '' ? array_sum($counts) : ($counts[$key] ?? 0); @endphp
                    <a
                        href="{{ route('admin.ads.index', array_filter(['approval_status' => $key, 'ad_type' => $filters['ad_type'], 'q' => $filters['q']])) }}"
                        class="shadcn-badge {{ $filters['approval_status'] === $key ? 'bg-[#00A859] text-white' : 'bg-white border border-slate-200 text-slate-700' }}"
                    >
                        {{ $label }} ({{ $cnt }})
                    </a>
                @endforeach
            </div>
            <a href="{{ route('ads.campaigns.index') }}" class="shadcn-btn shadcn-btn-secondary text-xs">Open Advertiser Studio</a>
        </div>

        <form method="GET" action="{{ route('admin.ads.index') }}" class="shadcn-card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search campaign name..." class="shadcn-input sm:col-span-2">
            <select name="ad_type" class="shadcn-select">
                <option value="">All Native Ad Types</option>
                @foreach ($adTypes as $type)
                    <option value="{{ $type }}" @selected($filters['ad_type'] === $type)>{{ ucwords(str_replace('_', ' ', $type)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="shadcn-btn shadcn-btn-primary">Filter</button>
        </form>

        <div class="shadcn-table-wrap">
            <table class="shadcn-table">
                <thead>
                    <tr>
                        <th>Campaign & Creative</th>
                        <th>Advertiser</th>
                        <th>Budget / Spend</th>
                        <th>Impressions & Clicks</th>
                        <th>Approval & Run State</th>
                        <th class="text-right">Moderation</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($campaigns as $campaign)
                        @php
                            $impressions = (int) ($campaign->creatives_sum_impressions_count ?? 0);
                            $clicks = (int) ($campaign->creatives_sum_clicks_count ?? 0);
                            $ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0;
                        @endphp
                        <tr>
                            <td class="max-w-xs">
                                <div class="font-semibold text-[#191C1E]">{{ $campaign->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ ucwords(str_replace('_', ' ', $campaign->ad_type)) }} • {{ strtoupper($campaign->billing_model) }}
                                </div>
                                @foreach ($campaign->creatives->take(1) as $creative)
                                    <div class="mt-1 text-xs text-[#006D38] truncate">
                                        Slot: {{ $creative->placement?->name }} — "{{ $creative->headline }}"
                                    </div>
                                @endforeach
                            </td>
                            <td>
                                <div class="font-medium text-slate-800">{{ $campaign->organization?->name ?? $campaign->advertiser?->name }}</div>
                                <div class="text-xs text-slate-500">{{ $campaign->advertiser?->email }}</div>
                            </td>
                            <td class="font-display-num text-xs">
                                <div class="font-bold text-[#191C1E]">৳{{ number_format((float) $campaign->budget_bdt, 0) }}</div>
                                <div class="text-slate-500">Spent: ৳{{ number_format((float) $campaign->spent_bdt, 0) }}</div>
                            </td>
                            <td class="font-display-num text-xs">
                                <div>{{ number_format($impressions) }} impr • {{ number_format($clicks) }} clicks</div>
                                <div class="text-[#006D38] font-semibold">CTR {{ $ctr }}%</div>
                            </td>
                            <td>
                                <div class="flex flex-col gap-1 items-start">
                                    <span class="shadcn-badge {{ $campaign->approval_status === 'approved' ? 'badge-emerald' : ($campaign->approval_status === 'rejected' ? 'badge-red' : 'badge-amber') }}">
                                        {{ ucfirst($campaign->approval_status) }}
                                    </span>
                                    <span class="shadcn-badge badge-slate">Run: {{ ucfirst($campaign->status) }}</span>
                                </div>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    @if ($campaign->approval_status !== 'approved')
                                        <form method="POST" action="{{ route('admin.ads.status', $campaign) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary text-xs">Approve</button>
                                        </form>
                                    @endif
                                    @if ($campaign->status === 'active')
                                        <form method="POST" action="{{ route('admin.ads.status', $campaign) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="pause">
                                            <button type="submit" class="shadcn-btn shadcn-btn-amber text-xs">Pause</button>
                                        </form>
                                    @elseif ($campaign->approval_status === 'approved' && $campaign->status === 'paused')
                                        <form method="POST" action="{{ route('admin.ads.status', $campaign) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="resume">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary text-xs">Resume</button>
                                        </form>
                                    @endif
                                    @if ($campaign->approval_status !== 'rejected')
                                        <form method="POST" action="{{ route('admin.ads.status', $campaign) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="shadcn-btn shadcn-btn-danger text-xs">Reject</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-slate-500">No native ad campaigns found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $campaigns->links() }}</div>
    </div>
@endsection
