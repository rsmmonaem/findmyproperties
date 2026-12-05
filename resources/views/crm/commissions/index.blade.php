@extends('layouts.workspace')

@section('title', 'Agent Commissions — Seller CRM')
@section('page_title', 'Broker Agreements & Commission Approvals')
@section('page_subtitle', $organization->name.' · Sign agent agreements and approve commission ledger payouts')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pending Approval</span>
            <p class="mt-2 font-display text-2xl font-bold tabular-nums text-[#7F5700]">৳{{ number_format($summary['pending_bdt']) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Approved Payable</span>
            <p class="mt-2 font-display text-2xl font-bold tabular-nums text-[#00A859]">৳{{ number_format($summary['approved_bdt']) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Paid Out</span>
            <p class="mt-2 font-display text-2xl font-bold tabular-nums text-[#191C1E]">৳{{ number_format($summary['paid_bdt']) }}</p>
        </div>
    </div>

    {{-- Agreements --}}
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Seller-Agent Commission Agreements</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Code</th>
                        <th class="px-5 py-3">Agent</th>
                        <th class="px-5 py-3">Scope & Terms</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($agreements as $agr)
                        <tr>
                            <td class="px-5 py-3.5 font-mono font-bold text-[#006D38]">{{ $agr->agreement_code }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-[#191C1E]">{{ $agr->agent?->name }}</p>
                                <p class="text-slate-500">{{ $agr->agent?->agentProfile?->agency_name }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold">
                                    {{ ucfirst($agr->agreement_type) }}:
                                    {{ $agr->agreement_type === 'fixed' ? '৳'.number_format((float) $agr->rate_or_amount) : $agr->rate_or_amount.'%' }}
                                </p>
                                <p class="text-slate-500">{{ $agr->property?->title ?? 'All Organization Inventory' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $agr->status === 'active' ? 'bg-emerald-50 text-[#006D38]' : 'bg-amber-50 text-[#7F5700]' }}">
                                    {{ ucfirst($agr->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if($agr->status === 'pending' && $member->hasPermission('commissions.approve'))
                                    <form method="POST" action="{{ route('crm.commissions.agreements.approve', $agr) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="h-8 px-3 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">
                                            Sign & Activate
                                        </button>
                                    </form>
                                @else
                                    <span class="text-slate-400">{{ $agr->signed_at ? 'Signed '.$agr->signed_at->format('M d, Y') : '—' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No agreements found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Append-Only Ledger --}}
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Commission Ledger Entries (Append-Only)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Deal</th>
                        <th class="px-5 py-3">Agent</th>
                        <th class="px-5 py-3">Type & Amount</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Seller Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($ledgerEntries as $entry)
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-mono font-bold text-[#191C1E]">{{ $entry->deal?->deal_code }}</p>
                                <p class="text-slate-500">{{ $entry->deal?->property?->title }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-medium">{{ $entry->agent?->name }}</td>
                            <td class="px-5 py-3.5">
                                <span class="font-display font-bold text-[#00A859] tabular-nums">৳{{ number_format((float) $entry->amount, 2) }}</span>
                                <span class="ml-1 text-[10px] uppercase font-bold text-slate-500">({{ $entry->entry_type }})</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $entry->status === 'paid' ? 'bg-emerald-50 text-[#006D38]' : ($entry->status === 'approved' ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-[#7F5700]') }}">
                                    {{ ucfirst($entry->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if($member->hasPermission('commissions.approve') && $entry->entry_type === 'accrual')
                                    @if($entry->status === 'pending')
                                        <form method="POST" action="{{ route('crm.commissions.ledger.approve', $entry) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="h-8 px-3 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">Approve</button>
                                        </form>
                                    @elseif($entry->status === 'approved')
                                        <form method="POST" action="{{ route('crm.commissions.ledger.pay', $entry) }}" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            <input name="payout_reference" type="text" required placeholder="BEFTN Ref..." class="h-8 w-28 rounded-lg border border-slate-300 px-2 text-xs">
                                            <button type="submit" class="h-8 px-3 rounded-lg bg-[#191C1E] hover:bg-slate-800 text-white text-xs font-semibold">Record Payout</button>
                                        </form>
                                    @else
                                        <span class="text-slate-400">{{ $entry->payout_reference ?? 'Settled' }}</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">{{ $entry->payout_reference ?? '—' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No ledger entries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($ledgerEntries->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $ledgerEntries->links() }}</div>
        @endif
    </div>
</div>
@endsection
