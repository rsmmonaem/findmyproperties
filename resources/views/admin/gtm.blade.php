@extends('layouts.admin')

@section('title', 'GTM & Tracking Center — Super Admin Control Tower')
@section('page_title', 'GTM & Consent-Aware Tracking Center')
@section('page_subtitle', 'Configure Google Tag Manager per environment with zero PII leakage')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @foreach($configs as $config)
            <div class="shadcn-card p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-base font-bold text-[#191C1E] uppercase">{{ $config->environment }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $config->is_enabled ? 'bg-emerald-50 text-[#006D38]' : 'bg-slate-100 text-slate-600' }}">
                        {{ $config->is_enabled ? 'Active' : 'Disabled' }} • v{{ $config->version }}
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.gtm.update', $config) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">GTM Container ID</label>
                        <input type="text" name="container_id" value="{{ $config->container_id }}" placeholder="GTM-XXXXXXX" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Domain Mapping</label>
                        <input type="text" name="domain_mapping" value="{{ $config->domain_mapping }}" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                        <input type="checkbox" name="is_enabled" value="1" @checked($config->is_enabled) class="rounded text-[#00A859]">
                        Enable GTM in {{ $config->environment }}
                    </label>
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                        <input type="checkbox" name="consent_required" value="1" @checked($config->consent_required) class="rounded text-[#00A859]">
                        Require User Analytics Consent
                    </label>
                    <button type="submit" class="w-full h-9 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">Save {{ ucfirst($config->environment) }} Config</button>
                </form>

                <div class="pt-3 border-t border-slate-100">
                    <div class="text-[11px] font-bold uppercase text-slate-400 mb-1.5">Approved Non-PII Events</div>
                    <div class="flex flex-wrap gap-1">
                        @foreach($config->approved_events ?? [] as $ev)
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">{{ $ev }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
