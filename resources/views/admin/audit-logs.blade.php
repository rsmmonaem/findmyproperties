@extends('layouts.admin')

@section('title', 'Audit & Security Logs — findmyproperties.xyz')
@section('page_title', 'Audit, Security & First-Party Telemetry')
@section('page_subtitle', 'Immutable governance audit logs, intrusion/access alerts, and zero-PII event logs.')

@section('content')
    <div class="space-y-5">
        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1">
            <a href="{{ route('admin.audit-logs.index', ['tab' => 'audit']) }}" class="rounded-md px-3.5 py-1.5 text-xs font-semibold {{ $tab === 'audit' ? 'bg-[#00A859] text-white' : 'text-slate-600' }}">
                Immutable Audit Logs
            </a>
            <a href="{{ route('admin.audit-logs.index', ['tab' => 'security']) }}" class="rounded-md px-3.5 py-1.5 text-xs font-semibold {{ $tab === 'security' ? 'bg-[#00A859] text-white' : 'text-slate-600' }}">
                Security Events
            </a>
            <a href="{{ route('admin.audit-logs.index', ['tab' => 'analytics']) }}" class="rounded-md px-3.5 py-1.5 text-xs font-semibold {{ $tab === 'analytics' ? 'bg-[#00A859] text-white' : 'text-slate-600' }}">
                First-Party Analytics (Zero PII)
            </a>
        </div>

        @if ($tab === 'audit')
            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="shadcn-card p-4 flex flex-wrap gap-3">
                <input type="hidden" name="tab" value="audit">
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search action, actor, model..." class="shadcn-input flex-1 min-w-[220px]">
                <button type="submit" class="shadcn-btn shadcn-btn-primary">Search Audit Trail</button>
            </form>

            <div class="shadcn-table-wrap">
                <table class="shadcn-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Actor</th>
                            <th>Action</th>
                            <th>Target Entity</th>
                            <th>Diff Snapshot</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($auditLogs as $log)
                            <tr>
                                <td class="text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                                <td>
                                    <div class="font-semibold text-xs text-[#191C1E]">{{ $log->actor?->name ?? 'System' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $log->ip_address ?? 'Internal' }}</div>
                                </td>
                                <td><span class="font-mono text-xs font-semibold text-[#006D38]">{{ $log->action }}</span></td>
                                <td class="text-xs text-slate-600">
                                    <div>{{ class_basename((string) $log->auditable_type) ?: '—' }}</div>
                                    <div class="font-mono text-[11px] text-slate-400">{{ $log->auditable_id }}</div>
                                </td>
                                <td class="max-w-sm">
                                    @if ($log->new_values)
                                        <code class="block rounded bg-slate-50 border border-slate-200 px-2 py-1 text-[11px] text-slate-700 overflow-x-auto">
                                            {{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}
                                        </code>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-sm text-slate-500">No audit logs found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $auditLogs->links() }}</div>
        @elseif ($tab === 'security')
            <div class="flex flex-wrap gap-2">
                @foreach (['info', 'warning', 'high', 'critical'] as $sev)
                    <a
                        href="{{ route('admin.audit-logs.index', ['tab' => 'security', 'severity' => $sev]) }}"
                        class="shadcn-badge {{ $filters['severity'] === $sev ? 'bg-[#191C1E] text-white' : 'bg-white border border-slate-200 text-slate-700' }}"
                    >
                        {{ strtoupper($sev) }} ({{ $severityCounts[$sev] ?? 0 }})
                    </a>
                @endforeach
            </div>

            <div class="shadcn-table-wrap">
                <table class="shadcn-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Severity</th>
                            <th>Event Type</th>
                            <th>User / IP</th>
                            <th>Context</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($securityEvents as $ev)
                            <tr>
                                <td class="text-xs text-slate-500 whitespace-nowrap">{{ $ev->created_at?->format('d M Y, H:i:s') }}</td>
                                <td>
                                    <span class="shadcn-badge {{ match($ev->severity) { 'critical', 'high' => 'badge-red', 'warning' => 'badge-amber', default => 'badge-slate' } }}">
                                        {{ strtoupper($ev->severity) }}
                                    </span>
                                </td>
                                <td class="font-mono text-xs font-semibold">{{ $ev->event_type }}</td>
                                <td class="text-xs text-slate-600">
                                    <div>{{ $ev->user?->email ?? 'Guest' }}</div>
                                    <div class="font-mono text-[11px] text-slate-400">{{ $ev->ip_address }}</div>
                                </td>
                                <td class="max-w-sm">
                                    <code class="block rounded bg-slate-50 border border-slate-200 px-2 py-1 text-[11px] text-slate-700 overflow-x-auto">
                                        {{ json_encode($ev->context ?? [], JSON_UNESCAPED_UNICODE) }}
                                    </code>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-sm text-slate-500">No security events recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $securityEvents->links() }}</div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach ($eventBreakdown as $stat)
                    <a href="{{ route('admin.audit-logs.index', ['tab' => 'analytics', 'event_name' => $stat->event_name]) }}" class="shadcn-card p-3 hover:border-[#00A859]">
                        <div class="font-mono text-[11px] text-slate-500 truncate">{{ $stat->event_name }}</div>
                        <div class="font-display-num text-xl font-bold text-[#191C1E] mt-1">{{ number_format($stat->total) }}</div>
                    </a>
                @endforeach
            </div>

            <div class="shadcn-table-wrap">
                <table class="shadcn-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Event Name</th>
                            <th>Persona / Location</th>
                            <th>Sanitized Properties (Zero PII)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($analyticsEvents as $ae)
                            <tr>
                                <td class="text-xs text-slate-500 whitespace-nowrap">{{ $ae->created_at?->format('d M Y, H:i:s') }}</td>
                                <td class="font-mono text-xs font-semibold text-[#006D38]">{{ $ae->event_name }}</td>
                                <td class="text-xs text-slate-600">
                                    <div>Persona: {{ $ae->active_persona ?? 'guest' }}</div>
                                    <div>Geo: {{ $ae->division_slug ?? '—' }} / {{ $ae->district_slug ?? '—' }}</div>
                                </td>
                                <td class="max-w-md">
                                    <code class="block rounded bg-slate-50 border border-slate-200 px-2 py-1 text-[11px] text-slate-700 overflow-x-auto">
                                        {{ json_encode($ae->properties ?? [], JSON_UNESCAPED_UNICODE) }}
                                    </code>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center text-sm text-slate-500">No analytics events recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $analyticsEvents->links() }}</div>
        @endif
    </div>
@endsection
