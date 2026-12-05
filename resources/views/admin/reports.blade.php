@extends('layouts.admin')

@section('title', 'Reports & Complaints — findmyproperties.xyz')
@section('page_title', 'Reports & Trust Complaints')
@section('page_subtitle', 'Investigate user-flagged listings, pricing discrepancies, and policy violations.')

@section('content')
    <div x-data="{
        modalOpen: false,
        actionUrl: '',
        targetStatus: 'resolved',
        openResolve(url, status) {
            this.actionUrl = url;
            this.targetStatus = status;
            this.modalOpen = true;
        }
    }" class="space-y-5">

        <div class="flex flex-wrap gap-2">
            @foreach (['' => 'All', 'open' => 'Open', 'investigating' => 'Investigating', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'] as $key => $label)
                @php $cnt = $key === '' ? array_sum($counts) : ($counts[$key] ?? 0); @endphp
                <a
                    href="{{ route('admin.reports.index', array_filter(['status' => $key])) }}"
                    class="shadcn-badge {{ $filters['status'] === $key ? 'bg-[#00A859] text-white' : 'bg-white border border-slate-200 text-slate-700' }}"
                >
                    {{ $label }} ({{ $cnt }})
                </a>
            @endforeach
        </div>

        <div class="shadcn-table-wrap">
            <table class="shadcn-table">
                <thead>
                    <tr>
                        <th>Target Entity</th>
                        <th>Reason & Description</th>
                        <th>Reporter</th>
                        <th>Status & Resolution</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $report)
                        <tr>
                            <td>
                                <span class="shadcn-badge badge-slate">{{ class_basename($report->reportable_type) }}</span>
                                <div class="mt-1 font-semibold text-[#191C1E]">
                                    {{ $report->reportable?->title ?? $report->reportable?->name ?? $report->reportable_id }}
                                </div>
                            </td>
                            <td class="max-w-md">
                                <div class="font-semibold text-xs uppercase tracking-wide text-[#E01E26]">{{ str_replace('_', ' ', $report->reason) }}</div>
                                <p class="text-xs text-slate-600 mt-1">{{ $report->description }}</p>
                            </td>
                            <td>
                                <div class="text-sm font-medium">{{ $report->reporter?->name ?? 'Anonymous' }}</div>
                                <div class="text-xs text-slate-500">{{ $report->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="max-w-xs">
                                @php
                                    $rBadge = match($report->status) {
                                        'resolved' => 'badge-emerald',
                                        'investigating' => 'badge-amber',
                                        'open' => 'badge-red',
                                        default => 'badge-slate',
                                    };
                                @endphp
                                <span class="shadcn-badge {{ $rBadge }}">{{ ucfirst($report->status) }}</span>
                                @if ($report->resolution_notes)
                                    <div class="text-xs text-slate-500 mt-1">{{ $report->resolution_notes }}</div>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="inline-flex gap-1.5">
                                    @if ($report->status === 'open')
                                        <form method="POST" action="{{ route('admin.reports.update', $report) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="investigating">
                                            <button type="submit" class="shadcn-btn shadcn-btn-amber text-xs">Investigate</button>
                                        </form>
                                    @endif
                                    @if (in_array($report->status, ['open', 'investigating'], true))
                                        <button type="button" @click="openResolve('{{ route('admin.reports.update', $report) }}', 'resolved')" class="shadcn-btn shadcn-btn-primary text-xs">Resolve</button>
                                        <button type="button" @click="openResolve('{{ route('admin.reports.update', $report) }}', 'dismissed')" class="shadcn-btn shadcn-btn-secondary text-xs">Dismiss</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-sm text-slate-500">No complaints or reports in queue.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $reports->links() }}</div>

        <div x-cloak x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="modalOpen = false" class="shadcn-card w-full max-w-md p-6 space-y-4">
                <h3 class="font-display-num text-base font-bold">Finalize Report</h3>
                <form method="POST" :action="actionUrl" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" :value="targetStatus">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Resolution Notes</label>
                        <textarea name="resolution_notes" rows="3" required placeholder="Explain investigation outcome and any action taken." class="shadcn-textarea"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="modalOpen = false" class="shadcn-btn shadcn-btn-secondary">Cancel</button>
                        <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Decision</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
