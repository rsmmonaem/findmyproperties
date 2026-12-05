@props([
    'currentPersona' => auth()->user()?->active_persona ?? 'buyer',
    'variant' => 'home',
])

@php
    $personaLabels = [
        'buyer' => 'Buyer',
        'seller' => 'Seller / Landlord',
        'agent' => 'Agent / Broker',
    ];
    $activeLabel = match ($currentPersona) {
        'seller' => 'Seller',
        'agent' => 'Agent',
        default => 'Buyer',
    };
    $switchRoute = \Illuminate\Support\Facades\Route::has('persona.switch') ? route('persona.switch') : null;
    $loginRoute = \Illuminate\Support\Facades\Route::has('login') ? route('login') : url('/login');
@endphp

@if($variant === 'explorer')
    <div x-data="{ open: false }" class="relative hidden xl:flex items-center bg-surface-container p-0.5 rounded-full">
        <button
            @click="open = !open"
            @click.outside="open = false"
            type="button"
            aria-expanded="false"
            :aria-expanded="open.toString()"
            class="px-3 py-1.5 rounded-full bg-surface-container-lowest font-label-md text-[13px] text-primary shadow-[0_2px_8px_rgba(25,28,30,0.06)] flex items-center gap-1 whitespace-nowrap cursor-pointer">
            <span>Active: {{ $activeLabel }}</span>
            <span class="material-symbols-outlined text-[16px]">expand_more</span>
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute right-0 top-full mt-2 w-64 bg-surface-container-lowest rounded-xl shadow-[0_12px_32px_-4px_rgba(15,23,42,0.08)] py-space-xs z-50 border border-surface-container">
            <div class="px-space-md py-space-xs border-b border-surface-container">
                <span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Operational Role</span>
            </div>
            @foreach(['buyer' => ['label' => 'Buyer', 'icon' => 'check_circle'], 'seller' => ['label' => 'Seller / Landlord', 'icon' => 'real_estate_agent'], 'agent' => ['label' => 'Agent / Broker', 'icon' => 'badge']] as $personaKey => $meta)
                @if(auth()->check() && $switchRoute)
                    <form method="POST" action="{{ $switchRoute }}">
                        @csrf
                        <input type="hidden" name="persona" value="{{ $personaKey }}">
                        <button type="submit" class="w-full flex items-center justify-between px-space-md py-space-sm hover:bg-surface-container-low transition-colors text-left">
                            <span class="font-label-md text-label-md {{ $currentPersona === $personaKey ? 'text-primary font-bold' : 'text-on-surface-variant' }}">
                                {{ $meta['label'] }}{{ $currentPersona === $personaKey ? ' (Current)' : '' }}
                            </span>
                            <span class="material-symbols-outlined text-[18px] {{ $currentPersona === $personaKey ? 'text-primary' : 'text-outline' }}">
                                {{ $currentPersona === $personaKey ? 'check_circle' : $meta['icon'] }}
                            </span>
                        </button>
                    </form>
                @else
                    <a href="{{ $personaKey === 'buyer' ? route('listings.index') : $loginRoute }}"
                       class="flex items-center justify-between px-space-md py-space-sm hover:bg-surface-container-low transition-colors">
                        <span class="font-label-md text-label-md {{ $currentPersona === $personaKey ? 'text-primary font-bold' : 'text-on-surface-variant' }}">
                            {{ $meta['label'] }}{{ $currentPersona === $personaKey ? ' (Current)' : '' }}
                        </span>
                        <span class="material-symbols-outlined text-[18px] {{ $currentPersona === $personaKey ? 'text-primary' : 'text-outline' }}">
                            {{ $currentPersona === $personaKey ? 'check_circle' : $meta['icon'] }}
                        </span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
@else
    <div class="relative group hidden 2xl:block">
        <button class="flex items-center gap-1.5 bg-surface-container-low hover:bg-surface-container px-3 py-1.5 rounded-full shadow-[0_1px_8px_rgba(0,0,0,0.04)] transition-all whitespace-nowrap" type="button">
            <span class="w-2 h-2 rounded-full bg-primary-container animate-pulse"></span>
            <span class="font-label-sm text-label-sm text-on-surface-variant">Active: <strong class="text-primary font-semibold">{{ $activeLabel }}</strong></span>
            <span class="material-symbols-outlined text-outline text-[16px]">expand_more</span>
        </button>
        <div class="absolute right-0 mt-2 w-64 bg-surface-container-lowest rounded-xl shadow-[0_12px_32px_-4px_rgba(15,23,42,0.08)] py-space-xs hidden group-hover:block transition-all z-50">
            <div class="px-space-md py-space-xs border-b border-surface-container">
                <span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Operational Role</span>
            </div>
            @foreach(['buyer' => ['label' => 'Buyer', 'icon' => 'check_circle'], 'seller' => ['label' => 'Seller / Landlord', 'icon' => 'real_estate_agent'], 'agent' => ['label' => 'Agent / Broker', 'icon' => 'badge']] as $personaKey => $meta)
                @if(auth()->check() && $switchRoute)
                    <form method="POST" action="{{ $switchRoute }}">
                        @csrf
                        <input type="hidden" name="persona" value="{{ $personaKey }}">
                        <button type="submit" class="w-full flex items-center justify-between px-space-md py-space-sm hover:bg-surface-container-low transition-colors text-left">
                            <span class="font-label-md text-label-md {{ $currentPersona === $personaKey ? 'text-primary font-bold' : 'text-on-surface-variant' }}">
                                {{ $meta['label'] }}{{ $currentPersona === $personaKey ? ' (Current)' : '' }}
                            </span>
                            <span class="material-symbols-outlined text-[18px] {{ $currentPersona === $personaKey ? 'text-primary' : 'text-outline' }}">
                                {{ $currentPersona === $personaKey ? 'check_circle' : $meta['icon'] }}
                            </span>
                        </button>
                    </form>
                @else
                    <a class="flex items-center justify-between px-space-md py-space-sm hover:bg-surface-container-low transition-colors"
                       href="{{ $personaKey === 'buyer' ? route('listings.index') : $loginRoute }}">
                        <span class="font-label-md text-label-md {{ $currentPersona === $personaKey ? 'text-primary font-bold' : 'text-on-surface-variant' }}">
                            {{ $meta['label'] }}{{ $currentPersona === $personaKey ? ' (Current)' : '' }}
                        </span>
                        <span class="material-symbols-outlined text-[18px] {{ $currentPersona === $personaKey ? 'text-primary' : 'text-outline' }}">
                            {{ $currentPersona === $personaKey ? 'check_circle' : $meta['icon'] }}
                        </span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
@endif
