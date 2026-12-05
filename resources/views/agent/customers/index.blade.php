@extends('layouts.workspace')

@section('title', 'Agent Customers — FindMyProperties.xyz')
@section('page_title', 'Private Agent Customers')
@section('page_subtitle', 'Strictly isolated client records private to your Agent account')

@section('content')
<div class="space-y-6" x-data="{ showAdd: false }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('agent.customers.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search name, phone, notes..." class="h-9 px-3 rounded-lg border border-slate-200 bg-white text-sm focus:border-[#00A859] focus:outline-none">
            <select name="customer_type" class="h-9 px-3 rounded-lg border border-slate-200 bg-white text-sm">
                <option value="">All Types</option>
                <option value="buyer" @selected($customerType === 'buyer')>Buyer</option>
                <option value="seller" @selected($customerType === 'seller')>Seller</option>
            </select>
            <button type="submit" class="h-9 px-4 rounded-lg bg-slate-900 text-white text-xs font-semibold">Filter</button>
        </form>
        <button @click="showAdd = !showAdd" type="button" class="h-9 px-4 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[18px]">person_add</span>
            <span>Add Private Client</span>
        </button>
    </div>

    <form x-show="showAdd" x-transition method="POST" action="{{ route('agent.customers.store') }}" class="rounded-xl border border-slate-200 bg-white p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" style="display:none;">
        @csrf
        <input type="text" name="name" required placeholder="Client Name *" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
        <input type="text" name="phone" required placeholder="Phone (+8801...) *" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
        <select name="customer_type" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
            <option value="buyer">Buyer Client</option>
            <option value="seller">Seller Client</option>
        </select>
        <select name="preferred_area_id" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
            <option value="">Preferred Area</option>
            @foreach($areas as $area)
                <option value="{{ $area->id }}">{{ $area->name_en }}</option>
            @endforeach
        </select>
        <input type="number" name="budget_min" placeholder="Min Budget (BDT)" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
        <input type="number" name="budget_max" placeholder="Max Budget (BDT)" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
        <input type="text" name="requirements_notes" placeholder="Requirement notes..." class="h-9 px-3 rounded-lg border border-slate-200 text-sm sm:col-span-2">
        <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
            <button type="submit" class="h-9 px-5 rounded-lg bg-[#00A859] text-white text-xs font-semibold">Save Client</button>
        </div>
    </form>

    <div class="rounded-xl border border-slate-200 bg-white overflow-x-auto shadow-2xs">
        <table class="w-full text-left border-collapse text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Client</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Preferred Area</th>
                    <th class="px-4 py-3">Budget Range</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($customers as $customer)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-[#191C1E]">{{ $customer->name }}</div>
                            <div class="text-xs text-slate-500">{{ $customer->phone }}</div>
                        </td>
                        <td class="px-4 py-3">{{ ucfirst($customer->customer_type) }}</td>
                        <td class="px-4 py-3">{{ $customer->preferredArea->name_en ?? 'Any' }}</td>
                        <td class="px-4 py-3 tabular-nums">
                            @if($customer->budget_min || $customer->budget_max)
                                ৳{{ number_format($customer->budget_min ?? 0) }} – ৳{{ number_format($customer->budget_max ?? 0) }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-[#006D38]">{{ ucfirst($customer->status) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No private clients found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
</div>
@endsection
