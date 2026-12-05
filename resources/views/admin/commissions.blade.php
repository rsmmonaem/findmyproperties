@extends('layouts.admin')

@section('title', 'Commission Oversight — findmyproperties.xyz')
@section('page_title', 'Broker Commission Ledger Oversight')
@section('page_subtitle', 'Append-only auditable commission ledger approvals & BEFTN payout verification.')

@section('content')
    <div x-data="{
        payoutOpen: false,
        payoutUrl: '',
        payoutDeal: '',
        openPayout(url, dealCode) {
            this.payoutUrl = url;
            this.payoutDeal = dealCode;
            this.payoutOpen = true;
        }
    }" class="space-y-5">

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="shadcn-card p-4">
                <div class="text-xs font-semibold uppercase text-slate-500">Pending Approval</div>
                <div class="mt-2 font-display-num text-2xl font-bold text-[#B45309]">৳{{ number_format($summary['pending_amount'], 0) }}</div>
                <div class="text-xs text-slate-500 mt-1">{{ $summary['pending_count'] }} entries</div>
            </div>
            <div class="shadcn-card p-4">
                <div class="text-xs font-semibold uppercase text-slate-500">Approved Awaiting Payout</div>
                <div class="mt-2 font-display-num text-2xl font-bold text-[#006D38]">৳{{ number_format($summary['approved_amount'], 0) }}</div>
                <div class="text-xs text-slate-500 mt-1">{{ $summary['approved_count'] }} entries</div>
            </div>
            <div class="shadcn-card p-4">
                <div class="text-xs font-semibold uppercase text-slate-500">Disbursed / Paid</div>
                <div class="mt-2 font-display-num text-2xl font-bold text-[#191C1E]">৳{{ number_format($summary['paid_amount'], 0) }}</div>
                <div class="text-xs text-slate-500 mt-1">Append-only verified</div>
            </div>
            <div class="shadcn-card p-4">
                <div class="text-xs font-semibold uppercase text-slate-500">Active Agreements</div>
                <div class="mt-2 font-display-num text-2xl font-bold text-[#191C1E]">{{ $summary['active_agreements_count'] }}</div>
                <div class="text-xs text-slate-500 mt-1">Seller ↔ Agent contracts</div>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.commissions.index') }}" class="shadcn-card p-4 flex flex-wrap gap-3">
            <select name="status" class="shadcn-select w-48">
                <option value="">All Statuses</option>
                @foreach (['pending', 'approved', 'paid', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <select name="entry_type" class="shadcn-select w-48">
                <option value="">All Entry Types</option>
                @foreach (['accrual', 'adjustment', 'refund', 'payout'] as $et)
                    <option value="{{ $et }}" @selected($filters['entry_type'] === $et)>{{ ucfirst($et) }}</option>
                @endforeach
            </select>
            <button type="submit" class="shadcn-btn shadcn-btn-primary">Filter Ledger</button>
        </form>

        <div class="shadcn-table-wrap">
            <table class="shadcn-table">
                <thead>
                    <tr>
                        <th>Deal & Agreement</th>
                        <th>Seller Org & Agent</th>
                        <th>Type & Amount</th>
                        <th>Status / Payout Ref</th>
                        <th class="text-right">Oversight Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ledgerEntries as $entry)
                        <tr>
                            <td>
                                <div class="font-mono text-xs font-bold text-[#191C1E]">{{ $entry->deal?->deal_code ?? 'Deal' }}</div>
                                <div class="text-xs text-slate-600">{{ $entry->deal?->property?->title }}</div>
                                <div class="text-[11px] text-slate-400">Agreement: {{ $entry->agreement?->agreement_code ?? 'Manual' }}</div>
                            </td>
                            <td>
                                <div class="text-sm font-medium text-slate-800">{{ $entry->organization?->name }}</div>
                                <div class="text-xs text-slate-500">Agent: {{ $entry->agent?->name }}</div>
                            </td>
                            <td>
                                <span class="shadcn-badge badge-slate">{{ ucfirst($entry->entry_type) }}</span>
                                <div class="mt-1 font-display-num text-base font-bold text-[#191C1E]">৳{{ number_format((float) $entry->amount, 2) }}</div>
                            </td>
                            <td>
                                @php
                                    $cBadge = match($entry->status) {
                                        'paid' => 'badge-emerald',
                                        'approved' => 'badge-blue',
                                        'cancelled' => 'badge-red',
                                        default => 'badge-amber',
                                    };
                                @endphp
                                <span class="shadcn-badge {{ $cBadge }}">{{ ucfirst($entry->status) }}</span>
                                @if ($entry->payout_reference)
                                    <div class="mt-1 font-mono text-xs text-slate-600">Ref: {{ $entry->payout_reference }}</div>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    @if ($entry->status === 'pending')
                                        <form method="POST" action="{{ route('admin.commissions.approve', $entry) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary text-xs">Approve</button>
                                        </form>
                                    @endif
                                    @if (in_array($entry->status, ['pending', 'approved'], true))
                                        <button
                                            type="button"
                                            @click="openPayout('{{ route('admin.commissions.approve', $entry) }}', @js($entry->deal?->deal_code ?? $entry->id))"
                                            class="shadcn-btn shadcn-btn-secondary text-xs"
                                        >
                                            Mark Paid
                                        </button>
                                    @endif
                                    @if ($entry->status === 'pending')
                                        <form method="POST" action="{{ route('admin.commissions.approve', $entry) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="cancel">
                                            <button type="submit" class="shadcn-btn shadcn-btn-danger text-xs">Cancel</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-sm text-slate-500">No commission ledger entries found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $ledgerEntries->links() }}</div>

        {{-- Mark Paid Modal --}}
        <div x-cloak x-show="payoutOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="payoutOpen = false" class="shadcn-card w-full max-w-md p-6 space-y-4">
                <h3 class="font-display-num text-base font-bold">Record Commission Payout</h3>
                <p class="text-xs text-slate-600">Confirm disbursement reference for <strong x-text="payoutDeal"></strong>.</p>
                <form method="POST" :action="payoutUrl" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="action" value="mark_paid">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Bank / BEFTN Payout Reference</label>
                        <input type="text" name="payout_reference" required placeholder="e.g. BEFTN-2026-10294" class="shadcn-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Oversight Notes</label>
                        <textarea name="notes" rows="2" class="shadcn-textarea" placeholder="Optional settlement note"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="payoutOpen = false" class="shadcn-btn shadcn-btn-secondary">Cancel</button>
                        <button type="submit" class="shadcn-btn shadcn-btn-primary">Confirm Payout</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
