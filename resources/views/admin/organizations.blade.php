@extends('layouts.admin')

@section('title', 'Organizations — findmyproperties.xyz')
@section('page_title', 'Organizations & Seller Tenants')
@section('page_subtitle', 'Oversee Developers, Real Estate Agencies, and Individual Seller workspaces.')

@section('content')
    <div class="space-y-5">
        <form method="GET" action="{{ route('admin.organizations.index') }}" class="shadcn-card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search org name, trade license, REHAB..." class="shadcn-input sm:col-span-2">
            <select name="type" class="shadcn-select">
                <option value="">All Types</option>
                @foreach (['individual', 'agency', 'developer'] as $t)
                    <option value="{{ $t }}" @selected($filters['type'] === $t)>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <select name="verification_status" class="shadcn-select">
                    <option value="">All KYC</option>
                    @foreach (['pending', 'verified', 'rejected'] as $vs)
                        <option value="{{ $vs }}" @selected($filters['verification_status'] === $vs)>{{ ucfirst($vs) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="shadcn-btn shadcn-btn-primary">Filter</button>
            </div>
        </form>

        <div class="shadcn-table-wrap">
            <table class="shadcn-table">
                <thead>
                    <tr>
                        <th>Organization</th>
                        <th>Owner</th>
                        <th>Licenses & REHAB</th>
                        <th>Tenancy Metrics</th>
                        <th>Status</th>
                        <th class="text-right">Governance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($organizations as $org)
                        <tr>
                            <td>
                                <div class="font-semibold text-[#191C1E]">{{ $org->name }}</div>
                                <div class="text-xs text-slate-500">{{ ucfirst($org->type) }} • /{{ $org->slug }}</div>
                            </td>
                            <td>
                                <div class="text-sm font-medium text-slate-800">{{ $org->owner?->name }}</div>
                                <div class="text-xs text-slate-500">{{ $org->owner?->email ?? $org->phone }}</div>
                            </td>
                            <td class="text-xs text-slate-600 font-mono">
                                <div>Trade: {{ $org->trade_license_number ?? 'N/A' }}</div>
                                <div>REHAB: {{ $org->rehab_membership_number ?? 'N/A' }}</div>
                            </td>
                            <td class="text-xs text-slate-600 font-display-num">
                                <div>{{ $org->members_count }} seats • {{ $org->properties_count }} listings</div>
                                <div>{{ $org->leads_count }} CRM leads</div>
                            </td>
                            <td>
                                <div class="flex flex-col gap-1 items-start">
                                    <span class="shadcn-badge {{ $org->verification_status === 'verified' ? 'badge-emerald' : ($org->verification_status === 'rejected' ? 'badge-red' : 'badge-amber') }}">
                                        {{ ucfirst($org->verification_status) }}
                                    </span>
                                    <span class="shadcn-badge {{ $org->status === 'active' ? 'badge-blue' : 'badge-red' }}">
                                        {{ ucfirst($org->status) }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    @if ($org->verification_status !== 'verified')
                                        <form method="POST" action="{{ route('admin.organizations.status', $org) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="verification_status" value="verified">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary text-xs">Verify</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.organizations.status', $org) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $org->status === 'active' ? 'suspended' : 'active' }}">
                                        <button type="submit" class="shadcn-btn {{ $org->status === 'active' ? 'shadcn-btn-danger' : 'shadcn-btn-secondary' }} text-xs">
                                            {{ $org->status === 'active' ? 'Suspend' : 'Restore' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-slate-500">No organizations found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $organizations->links() }}</div>
    </div>
@endsection
