@extends('layouts.admin')

@section('title', 'Transactions & Reversals — Super Admin Control Tower')
@section('page_title', 'Transaction Management & Reversal Center')
@section('page_subtitle', 'Immutable double-entry financial ledger with business-level reversal governance')

@section('content')
<div class="space-y-6" x-data="{ reverseModal: false, selectedTxId: null, selectedTxRef: '' }">
    <!-- Summary KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="shadcn-card p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Succeeded Revenue</div>
            <div class="mt-2 font-display-num text-2xl font-bold text-[#006D38]">৳{{ number_format($summary['succeeded_total']) }}</div>
        </div>
        <div class="shadcn-card p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Reversed / Refunded</div>
            <div class="mt-2 font-display-num text-2xl font-bold text-[#E01E26]">৳{{ number_format($summary['reversed_total']) }}</div>
        </div>
        <div class="shadcn-card p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Pending Transactions</div>
            <div class="mt-2 font-display-num text-2xl font-bold text-[#F2A900]">{{ number_format($summary['pending_count']) }}</div>
        </div>
        <div class="shadcn-card p-5">
            <div class="text-xs font-semibold text-slate-500 uppercase">Failed Transactions</div>
            <div class="mt-2 font-display-num text-2xl font-bold text-[#191C1E]">{{ number_format($summary['failed_count']) }}</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('admin.transactions.index') }}" class="shadcn-card p-4 flex flex-wrap items-center gap-3">
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search Reference (TXN-...)" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
        <select name="status" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
            <option value="">All Statuses</option>
            @foreach(['succeeded', 'pending', 'failed', 'reversed', 'refunded', 'cancelled'] as $st)
                <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <select name="module" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
            <option value="">All Modules</option>
            @foreach(['billing', 'native_ads', 'commissions', 'deals'] as $mod)
                <option value="{{ $mod }}" @selected($filters['module'] === $mod)>{{ ucwords(str_replace('_', ' ', $mod)) }}</option>
            @endforeach
        </select>
        <button type="submit" class="h-9 px-4 rounded-lg bg-[#00A859] text-white text-xs font-semibold">Filter</button>
    </form>

    <!-- Transactions Table -->
    <div class="shadcn-card overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Module / Type</th>
                    <th class="px-4 py-3">Organization / User</th>
                    <th class="px-4 py-3">Amount (BDT)</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3 text-right">Governance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $tx)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-mono text-xs font-bold text-[#191C1E]">{{ $tx->reference }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-xs">{{ ucwords(str_replace('_', ' ', $tx->transaction_type)) }}</div>
                            <div class="text-[11px] text-slate-500">{{ $tx->source_module }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-semibold">{{ $tx->organization->name ?? 'Platform' }}</div>
                            <div class="text-slate-500">{{ $tx->user->name ?? 'System' }}</div>
                        </td>
                        <td class="px-4 py-3 font-display-num font-bold {{ $tx->direction === 'credit' ? 'text-[#006D38]' : 'text-[#E01E26]' }}">
                            {{ $tx->direction === 'credit' ? '+' : '-' }}৳{{ number_format($tx->amount, 2) }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $tx->status === 'succeeded' ? 'bg-emerald-50 text-[#006D38]' : ($tx->status === 'reversed' ? 'bg-rose-50 text-[#E01E26]' : 'bg-slate-100 text-slate-700') }}">
                                {{ ucfirst($tx->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $tx->transacted_at?->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            @if($tx->status === 'succeeded' && $tx->reversal_transaction_id === null)
                                <button @click="selectedTxId = '{{ $tx->id }}'; selectedTxRef = '{{ $tx->reference }}'; reverseModal = true" type="button" class="px-3 py-1 rounded-lg border border-rose-200 text-[#E01E26] hover:bg-rose-50 text-xs font-semibold">
                                    Reverse
                                </button>
                            @elseif($tx->reversal_transaction_id)
                                <span class="text-[11px] text-slate-400">Linked Reversal</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No business transactions recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $transactions->links() }}

    <!-- Reversal Modal -->
    <div x-show="reverseModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
            <h3 class="font-display text-lg font-bold text-[#191C1E]">Initiate Business Reversal</h3>
            <p class="text-xs text-slate-600">Original Transaction <strong x-text="selectedTxRef"></strong> will remain immutable; a compensating reversal entry will be posted to the ledger.</p>
            <form :action="'/admin/transactions/' + selectedTxId + '/reverse'" method="POST" class="space-y-3">
                @csrf
                <textarea name="reason" required minlength="5" rows="3" placeholder="Mandatory reversal reason..." class="w-full p-3 rounded-lg border border-slate-200 text-sm"></textarea>
                <div class="flex justify-end gap-2">
                    <button @click="reverseModal = false" type="button" class="h-9 px-4 rounded-lg border border-slate-200 text-xs font-semibold">Cancel</button>
                    <button type="submit" class="h-9 px-4 rounded-lg bg-[#E01E26] text-white text-xs font-semibold">Confirm Reversal</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
