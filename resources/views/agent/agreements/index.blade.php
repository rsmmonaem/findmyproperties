@extends('layouts.workspace')

@section('title', 'Seller Agreements — FindMyProperties.xyz')
@section('page_title', 'Seller-Agent Relationships & Commission Agreements')
@section('page_subtitle', 'Formalize seller partnerships and commission contracts')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs space-y-4">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Request Seller Partnership</h2>
            <form method="POST" action="{{ route('agent.agreements.relationships.store') }}" class="space-y-3">
                @csrf
                <select name="organization_id" required class="w-full h-9 px-3 rounded-lg border border-slate-200 text-sm">
                    <option value="">Select Seller Organization *</option>
                    @foreach($organizations as $org)
                        <option value="{{ $org->id }}">{{ $org->name }} ({{ ucfirst($org->type) }})</option>
                    @endforeach
                </select>
                <textarea name="notes" rows="2" placeholder="Partnership notes..." class="w-full p-3 rounded-lg border border-slate-200 text-sm"></textarea>
                <button type="submit" class="h-9 px-4 rounded-lg bg-[#00A859] text-white text-xs font-semibold">Send Relationship Request</button>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs space-y-4">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Active Relationships</h2>
            <div class="divide-y divide-slate-100">
                @forelse($relationships as $rel)
                    <div class="py-2.5 flex items-center justify-between text-sm">
                        <div>
                            <div class="font-semibold text-[#191C1E]">{{ $rel->organization->name ?? 'Organization' }}</div>
                            <div class="text-xs text-slate-500">{{ $rel->notes ?? 'Standard broker partnership' }}</div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-[#006D38]">{{ ucfirst($rel->status) }}</span>
                    </div>
                @empty
                    <p class="py-4 text-xs text-slate-500">No seller relationships yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-x-auto shadow-2xs">
        <div class="px-4 py-3 border-b border-slate-200 font-display text-sm font-bold text-[#191C1E]">Commission Agreements</div>
        <table class="w-full text-left border-collapse text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Seller Organization</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Rate / Amount</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($agreements as $agreement)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $agreement->organization->name ?? 'Organization' }}</td>
                        <td class="px-4 py-3">{{ ucfirst($agreement->agreement_type) }}</td>
                        <td class="px-4 py-3 tabular-nums">
                            {{ $agreement->agreement_type === 'percentage' ? $agreement->commission_rate.'%' : '৳'.number_format($agreement->fixed_amount ?? 0) }}
                        </td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-[#006D38]">{{ ucfirst($agreement->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No commission agreements found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
