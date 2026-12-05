@extends('layouts.workspace')

@section('title', 'Smart Property Matching — FindMyProperties.xyz')
@section('page_title', 'Buyer Requirement & Property Matching')
@section('page_subtitle', 'Explainable match scores pairing active buyer requirements with verified inventory')

@section('content')
<div class="space-y-6">
    <form method="GET" action="{{ route('agent.matching.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 flex flex-wrap items-center gap-3">
        <select name="requirement_id" class="h-9 px-3 rounded-lg border border-slate-200 text-sm">
            <option value="">All Open Buyer Requirements</option>
            @foreach($requirements as $req)
                <option value="{{ $req->id }}" @selected($selectedRequirementId === $req->id)>{{ $req->title }} ({{ $req->area->name_en ?? 'Dhaka' }})</option>
            @endforeach
        </select>
        <input type="number" name="min_score" value="{{ $minScore }}" min="0" max="100" class="h-9 w-32 px-3 rounded-lg border border-slate-200 text-sm" placeholder="Min Score %">
        <button type="submit" class="h-9 px-4 rounded-lg bg-[#00A859] text-white text-xs font-semibold">Run Matching</button>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($matches as $match)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Matched Property</span>
                        <h3 class="font-display text-base font-bold text-[#191C1E]">{{ $match['property']->title ?? 'Property' }}</h3>
                        <p class="text-xs text-slate-500">৳{{ number_format($match['property']->asking_price ?? 0) }} • {{ $match['property']->area->name_en ?? '' }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-[#006D38] border border-emerald-200 text-xs font-bold tabular-nums">{{ $match['score'] }}%</span>
                </div>
                <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                    <strong>Buyer Requirement:</strong> {{ $match['requirement']->title ?? 'Requirement' }}
                    @if(!empty($match['factors']))
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach($match['factors'] as $factor)
                                <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[11px]">{{ $factor }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="md:col-span-2 rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
                No matches met the minimum score threshold ({{ $minScore }}%).
            </div>
        @endforelse
    </div>
</div>
@endsection
