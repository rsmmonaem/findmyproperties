@extends('layouts.workspace')

@section('title', 'Call Management Console — Seller CRM')
@section('page_title', 'Call Management Console')
@section('page_subtitle', $organization->name.' · 7-queue follow-up, outcome logging & visit scheduling')

@section('content')
<div x-data="{ showScheduleModal: false }" class="space-y-5">
    {{-- 7 Required Call Console Tabs --}}
    <div class="rounded-xl border border-slate-200/90 bg-white p-3 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Call queues">
            @foreach($tabs as $tabKey => $tabLabel)
                @php
                    $isActive = $activeTab === $tabKey;
                    $count = $tabCounts[$tabKey] ?? 0;
                    $isOverdue = $tabKey === 'overdue' && $count > 0;
                @endphp
                <a
                    href="{{ route('crm.calls.index', ['tab' => $tabKey]) }}"
                    role="tab"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all active:scale-[0.98] {{ $isActive ? 'bg-[#00A859] text-white shadow-xs' : ($isOverdue ? 'bg-rose-50 text-[#E01E26] hover:bg-rose-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200') }}"
                >
                    <span>{{ $tabLabel }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-white text-slate-700' }}">
                        {{ $count }}
                    </span>
                </a>
            @endforeach
        </div>

        <button
            type="button"
            @click="showScheduleModal = !showScheduleModal"
            class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#191C1E] hover:bg-slate-800 text-white text-xs font-semibold transition-all active:scale-[0.98]"
        >
            <span class="material-symbols-outlined text-[17px]">add_call</span>
            <span>Schedule Call</span>
        </button>
    </div>

    {{-- Schedule New Call Drawer --}}
    <form x-show="showScheduleModal" x-transition method="POST" action="{{ route('crm.calls.store') }}" class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3" style="display: none;">
        @csrf
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Select Lead *</label>
            <select name="lead_id" required class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-xs">
                @foreach($leads as $leadOption)
                    <option value="{{ $leadOption->id }}">{{ $leadOption->customer_name }} ({{ $leadOption->customer_phone }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Scheduled Date/Time *</label>
            <input name="scheduled_at" type="datetime-local" required value="{{ now()->addHours(1)->format('Y-m-d\TH:i') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Queue Status</label>
            <select name="status" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                <option value="scheduled">Scheduled</option>
                <option value="pending">Pending</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Assign Agent/Exec</label>
            <select name="assigned_employee_id" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" @selected($emp->id === $member->id)>{{ $emp->user?->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 lg:col-span-4">
            <input name="notes" type="text" placeholder="Call preparation notes & next action..." class="w-full h-10 rounded-lg border border-slate-300 px-3 text-xs">
        </div>
        <button type="submit" class="h-10 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">Save Call Task</button>
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Active Tab Call Queue --}}
        <div class="lg:col-span-8 space-y-3">
            @forelse($calls as $call)
                <div x-data="{ logging: false }" class="rounded-xl border border-slate-200/90 bg-white p-4 shadow-2xs space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('crm.leads.show', $call->lead_id) }}" class="font-display text-sm font-bold text-[#191C1E] hover:text-[#00A859]">
                                    {{ $call->lead?->customer_name ?? 'Lead' }}
                                </a>
                                <span class="text-xs font-mono text-slate-500">{{ $call->lead?->customer_phone }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $call->status === 'completed' ? 'bg-emerald-50 text-[#006D38]' : ($call->status === 'missed' ? 'bg-rose-50 text-[#E01E26]' : 'bg-amber-50 text-[#7F5700]') }}">
                                    {{ ucfirst($call->status) }}
                                </span>
                                @if($call->outcome)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">
                                        {{ str_replace('_', ' ', ucfirst($call->outcome)) }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-600">
                                {{ $call->lead?->property?->title ?? 'General Property Enquiry' }} ·
                                <span class="font-semibold tabular-nums {{ $call->scheduled_at->isPast() && in_array($call->status, ['scheduled', 'pending']) ? 'text-[#E01E26]' : 'text-slate-700' }}">
                                    {{ $call->scheduled_at->format('M d, Y · h:i A') }}
                                </span>
                            </p>
                            @if($call->notes)
                                <p class="mt-1 text-xs text-slate-500">{{ $call->notes }}</p>
                            @endif
                        </div>

                        <button
                            type="button"
                            @click="logging = !logging"
                            class="h-9 px-3.5 rounded-lg border border-slate-200 bg-white hover:border-[#00A859] text-xs font-semibold text-[#006D38] shrink-0"
                        >
                            <span x-text="logging ? 'Close' : 'Log Outcome / Follow-up'">Log Outcome / Follow-up</span>
                        </button>
                    </div>

                    {{-- Inline Call Outcome + Follow-up + Appointment Form --}}
                    <form x-show="logging" x-transition method="POST" action="{{ route('crm.calls.update', $call) }}" class="pt-3 border-t border-slate-100 space-y-3 bg-[#F8F9FC] p-3.5 rounded-lg" style="display: none;">
                        @csrf
                        @method('PATCH')
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Call Status</label>
                                <select name="status" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2 text-xs">
                                    <option value="completed" @selected($call->status === 'completed')>Completed</option>
                                    <option value="missed" @selected($call->status === 'missed')>Missed</option>
                                    <option value="pending" @selected($call->status === 'pending')>Pending</option>
                                    <option value="scheduled" @selected($call->status === 'scheduled')>Scheduled</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Outcome</label>
                                <select name="outcome" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2 text-xs">
                                    <option value="">Select outcome</option>
                                    <option value="interested" @selected($call->outcome === 'interested')>Interested</option>
                                    <option value="visit_booked" @selected($call->outcome === 'visit_booked')>Visit Booked</option>
                                    <option value="callback_requested" @selected($call->outcome === 'callback_requested')>Callback Requested</option>
                                    <option value="not_interested" @selected($call->outcome === 'not_interested')>Not Interested</option>
                                    <option value="no_answer" @selected($call->outcome === 'no_answer')>No Answer</option>
                                    <option value="deal_closed" @selected($call->outcome === 'deal_closed')>Deal Closed</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Duration (seconds)</label>
                                <input name="duration_seconds" type="number" min="0" value="{{ $call->duration_seconds ?? 180 }}" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Advance Lead Stage</label>
                                <select name="stage_id" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2 text-xs">
                                    <option value="">Keep current stage</option>
                                    @foreach($stages as $stage)
                                        <option value="{{ $stage->id }}" @selected($call->lead?->stage_id === $stage->id)>{{ $stage->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <input name="notes" type="text" value="{{ $call->notes }}" placeholder="Call outcome notes..." class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs">
                            <input name="next_action" type="text" value="{{ $call->next_action }}" placeholder="Next action..." class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-slate-200/70">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Schedule Next Follow-up (Optional)</label>
                                <input name="schedule_follow_up_at" type="datetime-local" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Book Property Visit / Appointment (Optional)</label>
                                <input name="schedule_appointment_at" type="datetime-local" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="h-9 px-4 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">
                                Save Outcome & Schedule
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200/90 bg-white p-10 text-center text-sm text-slate-500">
                    No calls in the <strong>{{ $tabs[$activeTab] }}</strong> queue.
                </div>
            @endforelse

            @if($calls->hasPages())
                <div class="pt-2">{{ $calls->links() }}</div>
            @endif
        </div>

        {{-- Right Rail: Follow-ups & Appointments --}}
        <div class="lg:col-span-4 space-y-5">
            <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-3">
                <h2 class="font-display text-sm font-bold text-[#191C1E]">Pending Follow-Ups</h2>
                <div class="space-y-2.5">
                    @forelse($followUps as $fu)
                        <div class="rounded-lg border border-slate-100 bg-[#F8F9FC] p-3 text-xs space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-semibold text-[#191C1E]">{{ $fu->title }}</p>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $fu->status === 'overdue' ? 'bg-rose-50 text-[#E01E26]' : 'bg-amber-50 text-[#7F5700]' }}">{{ ucfirst($fu->status) }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500">{{ $fu->lead?->customer_name }} · Due {{ $fu->due_at->format('M d, h:i A') }}</p>
                            <form method="POST" action="{{ route('crm.followups.update', $fu) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" class="text-[11px] font-semibold text-[#00A859] hover:underline">Mark Completed</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No pending follow-up tasks.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-3">
                <h2 class="font-display text-sm font-bold text-[#191C1E]">Property Visits & Appointments</h2>
                <div class="space-y-2.5">
                    @forelse($upcomingAppointments as $appt)
                        <div class="rounded-lg border border-slate-100 bg-[#F8F9FC] p-3 text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#191C1E]">{{ $appt->lead?->customer_name }}</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-[#006D38]">{{ ucfirst($appt->status) }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500">{{ $appt->scheduled_at->format('M d, Y h:i A') }} · {{ $appt->location }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No appointments booked yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
