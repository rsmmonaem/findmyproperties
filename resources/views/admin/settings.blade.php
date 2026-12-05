@extends('layouts.admin')

@section('title', 'Global Settings & Feature Flags — Super Admin Control Tower')
@section('page_title', 'Dynamic Global Settings & Feature Flags')
@section('page_subtitle', 'Versioned platform configuration and runtime feature governance (secrets remain in .env)')

@section('content')
<div class="space-y-6">
    <!-- Feature Flags -->
    <div class="shadcn-card p-5 space-y-4">
        <h2 class="font-display text-base font-bold text-[#191C1E]">Platform Feature Flags</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($featureFlags as $flag)
                <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 p-4">
                    <div>
                        <div class="text-sm font-bold text-[#191C1E]">{{ $flag->name }}</div>
                        <div class="text-xs text-slate-500">{{ $flag->description }}</div>
                        <code class="text-[11px] text-slate-400">{{ $flag->key }}</code>
                    </div>
                    <form method="POST" action="{{ route('admin.feature-flags.toggle', $flag) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ $flag->is_enabled ? 'bg-[#00A859] text-white' : 'bg-slate-200 text-slate-700' }}">
                            {{ $flag->is_enabled ? 'Enabled' : 'Disabled' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Versioned Settings by Group -->
    @foreach($settingsByGroup as $group => $items)
        <div class="shadcn-card p-5 space-y-4">
            <h2 class="font-display text-sm font-bold uppercase tracking-wider text-slate-500">{{ ucfirst($group) }} Settings</h2>
            <div class="divide-y divide-slate-100">
                @foreach($items as $setting)
                    <form method="POST" action="{{ route('admin.settings.update', $setting) }}" class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        @csrf
                        @method('PATCH')
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-[#191C1E]">{{ $setting->key }}</div>
                            <div class="text-[11px] text-slate-400">Version v{{ $setting->current_version }} • Type: {{ $setting->value_type }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" name="value" value="{{ $setting->value }}" class="h-9 w-56 px-3 rounded-lg border border-slate-200 text-sm">
                            <input type="text" name="reason" placeholder="Change reason" class="h-9 w-40 px-3 rounded-lg border border-slate-200 text-xs hidden md:block">
                            <button type="submit" class="h-9 px-4 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white text-xs font-semibold">Save</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endsection
