@extends('layouts.workspace')

@section('title', 'Employees & Permissions — Seller CRM')
@section('page_title', 'Team, Roles & Permissions')
@section('page_subtitle', $organization->name.' · Invite employees, assign RBAC roles & control tenant access')

@section('content')
<div class="space-y-6">
    {{-- Invite / Add Employee Card --}}
    @if($member->hasPermission('employees.manage'))
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-4">
            <div>
                <h2 class="font-display text-base font-bold text-[#191C1E]">Invite or Add Team Employee</h2>
                <p class="text-xs text-slate-500">Employees inherit organization RBAC permissions scoped strictly to {{ $organization->name }}.</p>
            </div>

            <form method="POST" action="{{ route('crm.employees.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                    <input name="name" type="text" required placeholder="e.g. Ayesha Siddika" class="w-full h-10 rounded-lg border border-slate-300 px-3 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Work Email *</label>
                    <input name="email" type="email" placeholder="ayesha@company.xyz" class="w-full h-10 rounded-lg border border-slate-300 px-3 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
                    <input name="phone" type="text" placeholder="+88017..." class="w-full h-10 rounded-lg border border-slate-300 px-3 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Organization Role *</label>
                    <select name="role_id" required class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-xs">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Job Title</label>
                    <input name="job_title" type="text" placeholder="Sales Executive" class="w-full h-10 rounded-lg border border-slate-300 px-3 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Initial Password (New Accounts)</label>
                    <input name="password" type="password" placeholder="Min 8 chars (optional)" class="w-full h-10 rounded-lg border border-slate-300 px-3 text-xs">
                </div>

                <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="receives_round_robin_leads" value="1" checked class="rounded border-slate-300 text-[#00A859]">
                        <span>Include in automatic round-robin lead routing</span>
                    </label>
                    <button type="submit" class="h-10 px-5 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold transition-all active:scale-[0.98]">
                        Add Employee to Organization
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Members Directory --}}
    <div class="rounded-xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Organization Members ({{ $members->count() }})</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Employee</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Round-Robin</th>
                        <th class="px-5 py-3">Effective Permissions</th>
                        @if($member->hasPermission('employees.manage'))
                            <th class="px-5 py-3 text-right">Update</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($members as $emp)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-[#191C1E]">{{ $emp->user?->name }}</p>
                                <p class="text-slate-500">{{ $emp->user?->email ?? $emp->user?->phone }}</p>
                                <p class="text-[11px] text-slate-400">{{ $emp->job_title }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">
                                {{ $emp->role?->name }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $emp->status === 'active' ? 'bg-emerald-50 text-[#006D38]' : ($emp->status === 'invited' ? 'bg-amber-50 text-[#7F5700]' : 'bg-rose-50 text-[#B8141B]') }}">
                                    {{ ucfirst($emp->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                {{ $emp->receives_round_robin_leads ? 'Enabled' : 'Paused' }}
                            </td>
                            <td class="px-5 py-3.5 max-w-xs">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($permissions as $perm)
                                        @if($emp->hasPermission($perm->key))
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] text-slate-700">{{ $perm->key }}</span>
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                            @if($member->hasPermission('employees.manage'))
                                <td class="px-5 py-3.5 text-right">
                                    <form method="POST" action="{{ route('crm.employees.update', $emp) }}" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role_id" class="h-8 rounded-lg border border-slate-200 bg-white px-2 text-[11px]">
                                            @foreach($roles as $role)
                                                <option value="{{ $role->id }}" @selected($emp->role_id === $role->id)>{{ $role->name }}</option>
                                            @endforeach
                                        </select>
                                        <select name="status" class="h-8 rounded-lg border border-slate-200 bg-white px-2 text-[11px]">
                                            <option value="active" @selected($emp->status === 'active')>Active</option>
                                            <option value="invited" @selected($emp->status === 'invited')>Invited</option>
                                            @if($emp->user_id !== $organization->owner_user_id)
                                                <option value="deactivated" @selected($emp->status === 'deactivated')>Deactivated</option>
                                            @endif
                                        </select>
                                        <input type="hidden" name="receives_round_robin_leads" value="{{ $emp->receives_round_robin_leads ? '1' : '0' }}">
                                        <button type="submit" class="h-8 px-2.5 rounded-lg bg-[#191C1E] hover:bg-slate-800 text-white text-[11px] font-semibold">
                                            Save
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
