@extends('layouts.admin')

@section('title', 'Subscriptions & Plans — findmyproperties.xyz')
@section('page_title', 'SaaS Subscriptions & Pricing Plans')
@section('page_subtitle', 'Manage Seller CRM, Developer Enterprise, and Agent Pro tiers and active tenant subscriptions.')

@section('content')
    <div class="space-y-6">
        {{-- Billing KPI Summary --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="shadcn-card p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Normalized Monthly Recurring Revenue</div>
                <div class="mt-2 font-display-num text-3xl font-bold text-[#006D38]">৳{{ number_format((float) $summary['mrr_bdt'], 0) }}</div>
            </div>
            <div class="shadcn-card p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Active / Trialing Subscriptions</div>
                <div class="mt-2 font-display-num text-3xl font-bold text-[#191C1E]">{{ $summary['active_count'] }}</div>
            </div>
            <div class="shadcn-card p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Past Due Accounts</div>
                <div class="mt-2 font-display-num text-3xl font-bold text-[#E01E26]">{{ $summary['past_due_count'] }}</div>
            </div>
        </div>

        {{-- Plans Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            @foreach ($plans as $plan)
                <div class="shadcn-card p-5 flex flex-col justify-between space-y-4">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="shadcn-badge badge-slate">{{ ucfirst($plan->target_persona) }}</span>
                            <span class="shadcn-badge {{ $plan->is_active ? 'badge-emerald' : 'badge-red' }}">
                                {{ $plan->is_active ? 'Active' : 'Archived' }}
                            </span>
                        </div>
                        <h3 class="mt-3 font-display-num text-lg font-bold text-[#191C1E]">{{ $plan->name }}</h3>
                        <div class="mt-1 font-display-num text-2xl font-bold text-[#006D38]">
                            ৳{{ number_format((float) $plan->price_monthly_bdt, 0) }}<span class="text-xs font-normal text-slate-500">/mo</span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            {{ $plan->active_subscriptions_count }} active subscribers •
                            {{ $plan->max_listings ? $plan->max_listings.' listings' : 'Unlimited listings' }} •
                            {{ $plan->max_employees ? $plan->max_employees.' seats' : 'Unlimited seats' }}
                        </div>
                        <ul class="mt-3 space-y-1 text-xs text-slate-600">
                            @foreach (($plan->features_json ?? []) as $feat)
                                <li class="flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[14px] text-[#00A859]">check</span>
                                    <span>{{ $feat }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <form method="POST" action="{{ route('admin.subscriptions.plans.update', $plan) }}" class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $plan->is_active ? 0 : 1 }}">
                        <span class="text-xs text-slate-500">Ad credits: ৳{{ number_format($plan->monthly_ad_credits_bdt) }}</span>
                        <button type="submit" class="shadcn-btn shadcn-btn-secondary text-xs">
                            {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

        {{-- Active Subscriptions Table --}}
        <div class="shadcn-table-wrap">
            <table class="shadcn-table">
                <thead>
                    <tr>
                        <th>Subscriber / Tenant</th>
                        <th>Plan</th>
                        <th>Billing & Amount</th>
                        <th>Validity Window</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subscriptions as $sub)
                        <tr>
                            <td>
                                <div class="font-semibold text-[#191C1E]">{{ $sub->organization?->name ?? $sub->user?->name }}</div>
                                <div class="text-xs text-slate-500">{{ $sub->user?->email ?? $sub->user?->phone }}</div>
                            </td>
                            <td>
                                <div class="font-medium text-slate-800">{{ $sub->plan?->name }}</div>
                                <div class="text-xs text-slate-500">{{ ucfirst($sub->plan?->target_persona ?? '') }}</div>
                            </td>
                            <td class="font-display-num">
                                <div class="font-bold">৳{{ number_format((float) $sub->amount_bdt, 0) }}</div>
                                <div class="text-xs text-slate-500">{{ ucfirst($sub->billing_cycle) }}</div>
                            </td>
                            <td class="text-xs text-slate-600">
                                {{ $sub->starts_at?->format('d M Y') }} → {{ $sub->ends_at?->format('d M Y') ?? 'Ongoing' }}
                            </td>
                            <td>
                                <span class="shadcn-badge {{ $sub->status === 'active' ? 'badge-emerald' : ($sub->status === 'past_due' ? 'badge-red' : 'badge-amber') }}">
                                    {{ ucfirst(str_replace('_', ' ', $sub->status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-sm text-slate-500">No subscriptions found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $subscriptions->links() }}</div>
    </div>
@endsection
