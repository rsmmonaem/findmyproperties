@extends('layouts.admin')

@section('title', 'Verification Queue — findmyproperties.xyz')
@section('page_title', 'Seller & Agent KYC Verification Queue')
@section('page_subtitle', 'Review NID, trade license, and broker credential submissions.')

@section('content')
    <div x-data="{
        rejectOpen: false,
        rejectUrl: '',
        rejectUser: '',
        openReject(url, userName) {
            this.rejectUrl = url;
            this.rejectUser = userName;
            this.rejectOpen = true;
        }
    }" class="space-y-5">

        <div class="flex flex-wrap items-center gap-2">
            @foreach (['' => 'All', 'pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'] as $key => $label)
                @php $cnt = $key === '' ? array_sum($counts) : ($counts[$key] ?? 0); @endphp
                <a
                    href="{{ route('admin.verifications.index', array_filter(['status' => $key, 'persona' => $filters['persona'], 'q' => $filters['q']])) }}"
                    class="shadcn-badge {{ $filters['status'] === $key ? 'bg-[#00A859] text-white' : 'bg-white border border-slate-200 text-slate-700' }}"
                >
                    {{ $label }} ({{ $cnt }})
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.verifications.index') }}" class="shadcn-card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search user name, phone, masked doc..." class="shadcn-input sm:col-span-2">
            <select name="persona" class="shadcn-select">
                <option value="">All Personas</option>
                @foreach (['seller', 'agent', 'buyer'] as $p)
                    <option value="{{ $p }}" @selected($filters['persona'] === $p)>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="shadcn-btn shadcn-btn-primary w-full">Filter</button>
                <a href="{{ route('admin.verifications.index') }}" class="shadcn-btn shadcn-btn-secondary">Reset</a>
            </div>
        </form>

        <div class="shadcn-table-wrap">
            <table class="shadcn-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Persona</th>
                        <th>Document</th>
                        <th>Status</th>
                        <th>Reviewer</th>
                        <th class="text-right">Decision</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($verifications as $v)
                        <tr>
                            <td>
                                <div class="font-semibold text-[#191C1E]">{{ $v->user?->name ?? 'Unknown' }}</div>
                                <div class="text-xs text-slate-500">{{ $v->user?->email ?? $v->user?->phone }}</div>
                            </td>
                            <td>
                                <span class="shadcn-badge badge-slate">{{ ucfirst($v->persona ?? 'N/A') }}</span>
                            </td>
                            <td>
                                <div class="font-medium text-slate-800">{{ strtoupper(str_replace('_', ' ', $v->document_type)) }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $v->document_number_masked ?? 'Masked' }} • Disk: {{ $v->storage_disk }}</div>
                            </td>
                            <td>
                                @php
                                    $vBadge = match($v->status) {
                                        'verified' => 'badge-emerald',
                                        'rejected' => 'badge-red',
                                        default => 'badge-amber',
                                    };
                                @endphp
                                <span class="shadcn-badge {{ $vBadge }}">{{ ucfirst($v->status) }}</span>
                                @if ($v->rejection_reason)
                                    <div class="mt-1 text-xs text-red-700 max-w-xs">{{ $v->rejection_reason }}</div>
                                @endif
                            </td>
                            <td class="text-xs text-slate-500">
                                @if ($v->reviewer)
                                    <div>{{ $v->reviewer->name }}</div>
                                    <div>{{ $v->reviewed_at?->format('d M Y, H:i') }}</div>
                                @else
                                    <span>Awaiting review</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($v->status !== 'verified')
                                        <form method="POST" action="{{ route('admin.verifications.update', $v) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="verified">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary text-xs">Approve KYC</button>
                                        </form>
                                    @endif
                                    @if ($v->status !== 'rejected')
                                        <button
                                            type="button"
                                            @click="openReject('{{ route('admin.verifications.update', $v) }}', @js($v->user?->name ?? 'User'))"
                                            class="shadcn-btn shadcn-btn-danger text-xs"
                                        >
                                            Reject
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-slate-500">No verification submissions found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $verifications->links() }}</div>

        <div x-cloak x-show="rejectOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="rejectOpen = false" class="shadcn-card w-full max-w-md p-6 space-y-4">
                <h3 class="font-display-num text-base font-bold text-[#191C1E]">Reject KYC Submission</h3>
                <p class="text-xs text-slate-600">Rejecting KYC for <strong x-text="rejectUser"></strong>.</p>
                <form method="POST" :action="rejectUrl" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="rejected">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Rejection Reason</label>
                        <textarea name="rejection_reason" rows="3" required placeholder="e.g., Blurry NID scan or mismatch with trade license." class="shadcn-textarea"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="rejectOpen = false" class="shadcn-btn shadcn-btn-secondary">Cancel</button>
                        <button type="submit" class="shadcn-btn shadcn-btn-danger">Confirm Reject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
