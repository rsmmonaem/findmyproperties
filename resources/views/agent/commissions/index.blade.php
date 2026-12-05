@extends('layouts.workspace')

@section('title', 'Deals & Commission Ledger — FindMyProperties.xyz')
@section('page_title', 'Deals & Auditable Commission Ledger')
@section('page_subtitle', 'Track closed deals and append-only commission accruals & payouts')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-500 font-semibold">Closed Deal Volume</div>
            <div class="mt-1 font-display text-xl font-bold tabular-nums">৳{{ number_format($summary['deal_volume_bdt']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-500 font-semibold">Pending Commission</div>
            <div class="mt-1 font-display text-xl font-bold text-[#F2A900] tabular-nums">৳{{ number_format($summary['pending_bdt']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-500 font-semibold">Approved Commission</div>
            <div class="mt-1 font-display text-xl font-bold text-[#00A859] tabular-nums">৳{{ number_format($summary['approved_bdt']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-500 font-semibold">Paid Out</div>
            <div class="mt-1 font-display text-xl font-bold text-[#006D38] tabular-nums">৳{{ number_format($summary['paid_bdt']) }}</div>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-x-auto shadow-2xs">
        <div class="px-4 py-3 border-b border-slate-200 font-display text-sm font-bold text-[#191C1E]">Append-Only Commission Ledger</div>
        <table class="w-full text-left border-collapse text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Deal</th>
                    <th class="px-4 py-3">Entry Type</th>
                    <th class="px-4 py-3">Amount (BDT)</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($ledgerEntries as $entry)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $entry->deal->deal_code ?? '—' }}</td>
                        <td class="px-4 py-3">{{ ucfirst($entry->entry_type) }}</td>
                        <td class="px-4 py-3 font-bold tabular-nums">৳{{ number_format($entry->amount) }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100">{{ ucfirst($entry->status) }}</span></td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $entry->created_at?->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No commission ledger entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
