@extends('layouts.workspace')

@section('title', $lead->customer_name.' — Lead CRM')
@section('page_title', $lead->customer_name)
@section('page_subtitle', 'Lead Pipeline Detail · Immutable Activity Audit')

@section('header_actions')
    <a href="{{ route('crm.leads.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
        ← Back to Pipeline
    </a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Left Column: Profile + Controls --}}
    <div class="lg:col-span-5 space-y-5">
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-800">
                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $lead->stage?->color_hex ?? '#00A859' }}"></span>
                        {{ $lead->stage?->name }}
                    </span>
                    <h2 class="mt-2 font-display text-lg font-bold text-[#191C1E]">{{ $lead->customer_name }}</h2>
                    <p class="text-xs text-slate-500">{{ $lead->customer_phone }} @if($lead->customer_email) · {{ $lead->customer_email }} @endif</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase {{ $lead->status === 'converted' ? 'bg-emerald-50 text-[#006D38]' : ($lead->status === 'lost' ? 'bg-rose-50 text-[#E01E26]' : 'bg-amber-50 text-[#7F5700]') }}">
                    {{ $lead->status }}
                </span>
            </div>

            @if($lead->message)
                <div class="rounded-lg bg-[#F8F9FC] border border-slate-200/80 p-3 text-xs text-slate-700">
                    "{{ $lead->message }}"
                </div>
            @endif

            <div class="grid grid-cols-2 gap-3 text-xs pt-2 border-t border-slate-100">
                <div>
                    <span class="text-slate-400 block">Estimated Budget</span>
                    <strong class="text-[#00A859] font-display text-sm tabular-nums">{{ $lead->estimated_budget ? '৳'.number_format($lead->estimated_budget) : 'Not stated' }}</strong>
                </div>
                <div>
                    <span class="text-slate-400 block">Preferred Channel</span>
                    <strong class="text-[#191C1E]">{{ ucfirst($lead->preferred_contact) }}</strong>
                </div>
                <div>
                    <span class="text-slate-400 block">Property</span>
                    <strong class="text-[#191C1E] line-clamp-1">{{ $lead->property?->title ?? 'General' }}</strong>
                </div>
                <div>
                    <span class="text-slate-400 block">Source / UTM</span>
                    <strong class="text-[#191C1E]">{{ str_replace('_', ' ', ucfirst($lead->source)) }} @if($lead->utm_campaign) ({{ $lead->utm_campaign }}) @endif</strong>
                </div>
            </div>
        </div>

        {{-- Update Stage --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-4">
            <h3 class="font-display text-sm font-bold text-[#191C1E]">Stage & Priority</h3>

            <form method="POST" action="{{ route('crm.leads.stage', $lead) }}" class="space-y-2.5">
                @csrf
                @method('PATCH')
                <label class="block text-xs font-semibold text-slate-600">Pipeline Stage</label>
                <div class="flex gap-2">
                    <select name="stage_id" class="flex-1 h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                        @foreach($stages as $stage)
                            <option value="{{ $stage->id }}" @selected($stage->id === $lead->stage_id)>{{ $stage->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-9 px-3.5 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">Save</button>
                </div>
                <input name="note" type="text" placeholder="Optional stage transition note..." class="w-full h-8 rounded-lg border border-slate-200 px-2.5 text-xs">
            </form>

            <form method="POST" action="{{ route('crm.leads.priority', $lead) }}" class="pt-3 border-t border-slate-100 space-y-2">
                @csrf
                @method('PATCH')
                <label class="block text-xs font-semibold text-slate-600">Priority Level</label>
                <div class="flex gap-2">
                    <select name="priority" class="flex-1 h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                        @foreach(['low', 'medium', 'high', 'urgent'] as $prio)
                            <option value="{{ $prio }}" @selected($lead->priority === $prio)>{{ ucfirst($prio) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-9 px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold">Update</button>
                </div>
            </form>

            @if($member->hasPermission('leads.reassign'))
                <form method="POST" action="{{ route('crm.leads.reassign', $lead) }}" class="pt-3 border-t border-slate-100 space-y-2">
                    @csrf
                    @method('PATCH')
                    <label class="block text-xs font-semibold text-slate-600">Reassign Employee (Same Tenant Only)</label>
                    <div class="flex gap-2">
                        <select name="assigned_employee_id" class="flex-1 h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" @selected($emp->id === $lead->assigned_employee_id)>
                                    {{ $emp->user?->name }} ({{ $emp->role?->name }})
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="h-9 px-3.5 rounded-lg bg-[#191C1E] hover:bg-slate-800 text-white text-xs font-semibold">Reassign</button>
                    </div>
                    <input name="reason" type="text" placeholder="Reason for reassignment..." class="w-full h-8 rounded-lg border border-slate-200 px-2.5 text-xs">
                </form>
            @endif
        </div>

        {{-- Quick Schedule Call --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-3">
            <h3 class="font-display text-sm font-bold text-[#191C1E]">Schedule Call Task</h3>
            <form method="POST" action="{{ route('crm.calls.store') }}" class="space-y-2.5">
                @csrf
                <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Scheduled At</label>
                        <input name="scheduled_at" type="datetime-local" required value="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}" class="w-full h-9 rounded-lg border border-slate-300 px-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Status</label>
                        <select name="status" class="w-full h-9 rounded-lg border border-slate-300 px-2 text-xs">
                            <option value="scheduled">Scheduled</option>
                            <option value="pending">Pending</option>
                        </select>
                    </div>
                </div>
                <input name="next_action" type="text" placeholder="Next action (e.g. Confirm visit)" class="w-full h-9 rounded-lg border border-slate-300 px-3 text-xs">
                <button type="submit" class="w-full h-9 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">
                    Add to Call Console
                </button>
            </form>
        </div>
    </div>

    {{-- Right Column: Note Form & Immutable Activity Timeline --}}
    <div class="lg:col-span-7 space-y-5">
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-3">
            <h3 class="font-display text-sm font-bold text-[#191C1E]">Log Activity Note</h3>
            <form method="POST" action="{{ route('crm.leads.notes', $lead) }}" class="flex gap-2">
                @csrf
                <input name="note" type="text" required placeholder="Add call summary, buyer preference, or negotiation note..." class="flex-1 h-10 rounded-lg border border-slate-300 px-3.5 text-xs focus:border-[#00A859] focus:outline-none">
                <button type="submit" class="h-10 px-4 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold shrink-0">Log Note</button>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-display text-base font-bold text-[#191C1E]">Immutable Activity Timeline</h3>
                    <p class="text-xs text-slate-500">Append-only audit trail (`lead_activities`)</p>
                </div>
                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-slate-600">
                    <span class="material-symbols-outlined text-[13px]">lock</span> Append-Only
                </span>
            </div>

            <div class="space-y-4 border-l-2 border-slate-200 pl-4 ml-2">
                @forelse($lead->activities as $activity)
                    <div class="relative">
                        <span class="absolute -left-[21px] top-1.5 w-2.5 h-2.5 rounded-full bg-[#00A859] ring-4 ring-white"></span>
                        <div class="rounded-lg border border-slate-100 bg-[#F8F9FC] p-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#191C1E]">{{ str_replace('_', ' ', ucfirst($activity->type)) }}</span>
                                <span class="text-[11px] text-slate-400">{{ $activity->created_at?->format('M d, Y h:i A') }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">By {{ $activity->actor?->name ?? 'System' }}</p>
                            @if($activity->payload)
                                <div class="mt-2 text-[11px] text-slate-700 space-y-0.5">
                                    @foreach($activity->payload as $k => $v)
                                        @if($v !== null && $v !== '')
                                            <p><span class="text-slate-400">{{ str_replace('_', ' ', ucfirst($k)) }}:</span> {{ is_array($v) ? json_encode($v) : $v }}</p>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">No activity recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
