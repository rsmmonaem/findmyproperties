@extends('layouts.workspace')

@section('title', 'Lead Pipeline — Seller CRM')
@section('page_title', 'Lead Pipeline')
@section('page_subtitle', $organization->name.' · Table & Kanban CRM workflow')

@section('header_actions')
    <div class="flex items-center gap-2">
        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs font-semibold">
            <a href="{{ route('crm.leads.index', array_merge(request()->except('page'), ['view' => 'table'])) }}" class="px-3 py-1.5 rounded-md transition-colors {{ $viewMode === 'table' ? 'bg-white text-[#191C1E] shadow-2xs' : 'text-slate-600 hover:text-[#191C1E]' }}">
                Table
            </a>
            <a href="{{ route('crm.leads.index', array_merge(request()->except('page'), ['view' => 'kanban'])) }}" class="px-3 py-1.5 rounded-md transition-colors {{ $viewMode === 'kanban' ? 'bg-white text-[#191C1E] shadow-2xs' : 'text-slate-600 hover:text-[#191C1E]' }}">
                Kanban
            </a>
        </div>
    </div>
@endsection

@section('content')
<div x-data="{ showAddLead: false }" class="space-y-5">
    {{-- Search & Filters + Add Lead Toggle --}}
    <div class="rounded-xl border border-slate-200/90 bg-white p-4 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-xs font-semibold text-slate-500">
                Showing <span class="text-[#191C1E] font-bold tabular-nums">{{ $leads->total() }}</span> tenant-scoped leads
            </p>
            <button
                type="button"
                @click="showAddLead = !showAddLead"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold transition-all active:scale-[0.98]"
            >
                <span class="material-symbols-outlined text-[17px]" x-text="showAddLead ? 'close' : 'person_add'">person_add</span>
                <span x-text="showAddLead ? 'Close Form' : 'Add Lead'">Add Lead</span>
            </button>
        </div>

        {{-- Add Lead Form --}}
        <form x-show="showAddLead" x-transition method="POST" action="{{ route('crm.leads.store') }}" class="rounded-xl border border-slate-200 bg-[#F8F9FC] p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" style="display: none;">
            @csrf
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Customer Name *</label>
                <input name="customer_name" type="text" required class="w-full h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Phone Number *</label>
                <input name="customer_phone" type="text" required placeholder="+88017..." class="w-full h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Email</label>
                <input name="customer_email" type="email" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Property</label>
                <select name="property_id" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                    <option value="">General Enquiry</option>
                    @foreach($properties as $prop)
                        <option value="{{ $prop->id }}">{{ $prop->reference_code }} — {{ $prop->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Priority</label>
                <select name="priority" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Estimated Budget (BDT)</label>
                <input name="estimated_budget" type="number" min="0" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Source</label>
                <select name="source" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                    <option value="walk_in">Walk-In</option>
                    <option value="phone_inbound">Inbound Phone</option>
                    <option value="property_enquiry">Property Enquiry</option>
                    <option value="callback_request">Callback Request</option>
                    <option value="agent_referral">Agent Referral</option>
                </select>
            </div>
            @if($member->hasPermission('leads.reassign'))
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Assign To</label>
                    <select name="assigned_employee_id" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected($emp->id === $member->id)>{{ $emp->user?->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Notes / Enquiry Message</label>
                <input name="message" type="text" class="w-full h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full h-9 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">
                    Create Lead
                </button>
            </div>
        </form>

        {{-- Filter Form --}}
        <form method="GET" action="{{ route('crm.leads.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <input
                name="search"
                type="text"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search name, phone, property..."
                class="lg:col-span-2 h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-[#00A859] focus:outline-none"
            >
            <select name="stage_id" class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                <option value="">All Stages</option>
                @foreach($stages as $stage)
                    <option value="{{ $stage->id }}" @selected(($filters['stage_id'] ?? '') === $stage->id)>{{ $stage->name }}</option>
                @endforeach
            </select>
            <select name="priority" class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                <option value="">All Priorities</option>
                @foreach(['urgent', 'high', 'medium', 'low'] as $prio)
                    <option value="{{ $prio }}" @selected(($filters['priority'] ?? '') === $prio)>{{ ucfirst($prio) }}</option>
                @endforeach
            </select>
            <select name="status" class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs">
                <option value="">All Statuses</option>
                @foreach(['open', 'converted', 'lost', 'archived'] as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 h-9 rounded-lg bg-[#191C1E] hover:bg-slate-800 text-white text-xs font-semibold">Apply</button>
                <a href="{{ route('crm.leads.index', ['view' => $viewMode]) }}" class="h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium flex items-center text-slate-600">Reset</a>
            </div>
        </form>
    </div>

    @if($viewMode === 'kanban')
        {{-- Kanban Pipeline View --}}
        <div class="overflow-x-auto pb-4">
            <div class="inline-flex gap-4 min-w-full">
                @foreach($stages as $stage)
                    @php $colLeads = $kanbanColumns->get($stage->id, collect()); @endphp
                    <div class="w-76 shrink-0 rounded-xl border border-slate-200/90 bg-slate-50/80 flex flex-col max-h-[72vh]">
                        <div class="px-3.5 py-3 border-b border-slate-200/80 bg-white rounded-t-xl flex items-center justify-between">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $stage->color_hex }}"></span>
                                <span class="text-xs font-bold text-[#191C1E] truncate">{{ $stage->name }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[11px] font-bold tabular-nums text-slate-600">{{ $colLeads->count() }}</span>
                        </div>
                        <div class="p-2.5 space-y-2.5 overflow-y-auto flex-1">
                            @forelse($colLeads as $lead)
                                <div class="rounded-lg border border-slate-200/90 bg-white p-3 shadow-2xs space-y-2 hover:border-[#00A859]/50 transition-colors">
                                    <div class="flex items-start justify-between gap-2">
                                        <a href="{{ route('crm.leads.show', $lead) }}" class="text-xs font-bold text-[#191C1E] hover:text-[#00A859]">
                                            {{ $lead->customer_name }}
                                        </a>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $lead->priority === 'urgent' ? 'bg-rose-50 text-[#E01E26]' : ($lead->priority === 'high' ? 'bg-amber-50 text-[#7F5700]' : 'bg-slate-100 text-slate-600') }}">
                                            {{ ucfirst($lead->priority) }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">{{ $lead->customer_phone }}</p>
                                    @if($lead->property)
                                        <p class="text-[11px] font-medium text-slate-700 line-clamp-1">{{ $lead->property->title }}</p>
                                    @endif
                                    @if($lead->estimated_budget)
                                        <p class="text-[11px] font-bold text-[#00A859] tabular-nums">৳{{ number_format($lead->estimated_budget) }}</p>
                                    @endif
                                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                                        <span class="text-[10px] text-slate-400 truncate">{{ $lead->assignedEmployee?->user?->name ?? 'Unassigned' }}</span>
                                        <form method="POST" action="{{ route('crm.leads.stage', $lead) }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="stage_id" onchange="this.form.submit()" aria-label="Change stage" class="h-6 rounded border border-slate-200 bg-slate-50 px-1.5 text-[10px] font-medium">
                                                @foreach($stages as $sOpt)
                                                    <option value="{{ $sOpt->id }}" @selected($sOpt->id === $lead->stage_id)>{{ $sOpt->name }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <p class="py-6 text-center text-[11px] text-slate-400">No leads</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        {{-- Table View --}}
        <div class="rounded-xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3">Lead / Contact</th>
                            <th class="px-5 py-3">Property & Budget</th>
                            <th class="px-5 py-3">Stage</th>
                            <th class="px-5 py-3">Priority</th>
                            <th class="px-5 py-3">Assignee</th>
                            <th class="px-5 py-3 text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($leads as $lead)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('crm.leads.show', $lead) }}" class="font-semibold text-[#191C1E] hover:text-[#00A859]">{{ $lead->customer_name }}</a>
                                    <p class="text-slate-500">{{ $lead->customer_phone }} @if($lead->customer_email) · {{ $lead->customer_email }} @endif</p>
                                    <span class="text-[10px] text-slate-400">{{ str_replace('_', ' ', ucfirst($lead->source)) }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-800 line-clamp-1">{{ $lead->property?->title ?? 'General' }}</p>
                                    <p class="text-[#00A859] font-semibold tabular-nums">
                                        {{ $lead->estimated_budget ? '৳'.number_format($lead->estimated_budget) : '—' }}
                                    </p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <form method="POST" action="{{ route('crm.leads.stage', $lead) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="stage_id" onchange="this.form.submit()" aria-label="Update stage" class="h-8 rounded-lg border border-slate-200 bg-white px-2 text-xs font-medium">
                                            @foreach($stages as $sOpt)
                                                <option value="{{ $sOpt->id }}" @selected($sOpt->id === $lead->stage_id)>{{ $sOpt->name }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $lead->priority === 'urgent' ? 'bg-rose-50 text-[#E01E26]' : ($lead->priority === 'high' ? 'bg-amber-50 text-[#7F5700]' : 'bg-slate-100 text-slate-600') }}">
                                        {{ ucfirst($lead->priority) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">
                                    {{ $lead->assignedEmployee?->user?->name ?? 'Unassigned' }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('crm.leads.show', $lead) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 hover:border-[#00A859] font-semibold text-[#006D38]">
                                        Open →
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">No leads match your filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($leads->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $leads->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
