@php
    use App\Models\OrganizationMember;
    use App\Models\PlatformNotification;
    use App\Models\User;

    $authUser = auth()->user();
    $activePersona = $authUser?->active_persona ?? 'buyer';
    $activePersonasList = $authUser
        ? $authUser->personas()->where('status', 'active')->pluck('persona')->all()
        : [];

    $unreadNotifications = $authUser
        ? PlatformNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $authUser->id)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
        : collect();
    $unreadCount = $unreadNotifications->whereNull('read_at')->count();

    $sellerOrgs = ($authUser && $activePersona === 'seller')
        ? OrganizationMember::query()
            ->where('user_id', $authUser->id)
            ->where('status', 'active')
            ->with('organization')
            ->get()
            ->pluck('organization')
            ->filter()
            ->values()
        : collect();

    $currentOrg = $organization ?? request()->attributes->get('tenant_organization');
    $currentMember = $member ?? request()->attributes->get('tenant_member');

    $personaLabels = [
        'buyer' => ['label' => 'Buyer', 'sub' => 'Save & Enquire', 'icon' => 'home', 'badge' => 'bg-emerald-50 text-[#006D38] border-emerald-200'],
        'seller' => ['label' => 'Seller CRM', 'sub' => 'Listings & Leads', 'icon' => 'domain', 'badge' => 'bg-amber-50 text-[#7F5700] border-amber-200'],
        'agent' => ['label' => 'Agent / Broker', 'sub' => 'Deals & Commissions', 'icon' => 'badge', 'badge' => 'bg-rose-50 text-[#B8141B] border-rose-200'],
    ];
@endphp
<!DOCTYPE html>
<html class="scroll-smooth" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace — findmyproperties.xyz')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-[#F8F9FC] font-sans text-[#191C1E] antialiased selection:bg-[#77FCA3] selection:text-[#00210D]" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex bg-[#F8F9FC]">
        {{-- Mobile Sidebar Backdrop --}}
        <div
            x-show="sidebarOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs lg:hidden"
            style="display: none;"
        ></div>

        {{-- Shadcn-Harmonized Sidebar --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 w-68 bg-white border-r border-slate-200/90 flex flex-col transition-transform duration-200 ease-out lg:static lg:shrink-0"
        >
            {{-- Brand Lockup --}}
            <div class="h-16 px-5 border-b border-slate-200/80 flex items-center justify-between">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 group">
                    <img src="/images/logo.jpg" alt="findmyproperties.xyz logo" class="w-9 h-9 rounded-xl object-cover ring-1 ring-slate-200 shadow-xs">
                    <div class="flex flex-col">
                        <span class="font-display text-[15px] font-bold tracking-tight text-[#191C1E] leading-none">
                            findmyproperties<span class="text-[#00A859]">.xyz</span>
                        </span>
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mt-1">
                            {{ $personaLabels[$activePersona]['label'] ?? 'Workspace' }}
                        </span>
                    </div>
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    aria-label="Close navigation menu"
                    class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100"
                >
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            {{-- Tenant Org Card (for Seller Mode) --}}
            @if($activePersona === 'seller' && $currentOrg)
                <div class="px-4 pt-4">
                    <div class="rounded-xl border border-slate-200/80 bg-[#F8F9FC] p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Organization</span>
                            @if($currentOrg->verification_status === 'verified')
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-[#006D38]">
                                    <span class="material-symbols-outlined text-[12px]">verified</span> Verified
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[10px] font-bold text-[#7F5700]">
                                    {{ ucfirst($currentOrg->verification_status) }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm font-semibold text-[#191C1E] truncate">{{ $currentOrg->name }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $currentMember?->role?->name ?? 'Member' }} · {{ ucfirst($currentOrg->type) }}</p>

                        @if($sellerOrgs->count() > 1)
                            <form method="POST" action="{{ route('crm.organization.switch') }}" class="mt-2.5">
                                @csrf
                                <select
                                    name="organization_id"
                                    onchange="this.form.submit()"
                                    aria-label="Switch organization"
                                    class="w-full h-8 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 focus:border-[#00A859] focus:outline-none"
                                >
                                    @foreach($sellerOrgs as $orgOption)
                                        <option value="{{ $orgOption->id }}" @selected($orgOption->id === $currentOrg->id)>
                                            {{ $orgOption->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Context-Aware Navigation --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1" aria-label="Workspace Navigation">
                @if($activePersona === 'seller')
                    <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Seller CRM</p>
                    <a href="{{ route('crm.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('crm.dashboard') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">dashboard</span>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('crm.properties.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('crm.properties.*') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">apartment</span>
                        <span>Properties</span>
                    </a>
                    <a href="{{ route('crm.leads.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('crm.leads.*') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">view_kanban</span>
                        <span>Lead Pipeline</span>
                    </a>
                    <a href="{{ route('crm.calls.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('crm.calls.*') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">call</span>
                        <span>Call Console</span>
                    </a>
                    <a href="{{ route('crm.employees.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('crm.employees.*') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">group</span>
                        <span>Employees & Roles</span>
                    </a>
                    <a href="{{ route('crm.commissions.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('crm.commissions.*') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">payments</span>
                        <span>Agent Commissions</span>
                    </a>
                @elseif($activePersona === 'agent')
                    <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Agent & Broker Network</p>
                    <a href="{{ route('agent.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('agent.dashboard') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">dashboard</span>
                        <span>Agent Dashboard</span>
                    </a>
                    <a href="{{ route('agent.customers.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('agent.customers.*') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">lock_person</span>
                        <span>Private Customers</span>
                    </a>
                    <a href="{{ route('agent.matching.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('agent.matching.*') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">auto_awesome</span>
                        <span>Requirement Matching</span>
                    </a>
                    <a href="{{ route('agent.agreements.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('agent.agreements.*') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">handshake</span>
                        <span>Seller Agreements</span>
                    </a>
                    <a href="{{ route('agent.commissions.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('agent.commissions.*') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">account_balance_wallet</span>
                        <span>Deals & Commission Ledger</span>
                    </a>
                @else
                    <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Buyer Workspace</p>
                    <a href="{{ route('buyer.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all active:scale-[0.98] {{ request()->routeIs('buyer.dashboard') ? 'bg-[#00A859] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}">
                        <span class="material-symbols-outlined text-[19px]">space_dashboard</span>
                        <span>Buyer Overview</span>
                    </a>
                    <a href="{{ route('buyer.dashboard') }}#saved" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-[#191C1E] transition-all">
                        <span class="material-symbols-outlined text-[19px]">favorite</span>
                        <span>Saved Properties</span>
                    </a>
                    <a href="{{ route('buyer.dashboard') }}#enquiries" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-[#191C1E] transition-all">
                        <span class="material-symbols-outlined text-[19px]">mail</span>
                        <span>Submitted Enquiries</span>
                    </a>
                    <a href="{{ route('buyer.dashboard') }}#requirements" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-[#191C1E] transition-all">
                        <span class="material-symbols-outlined text-[19px]">manage_search</span>
                        <span>Buyer Requirements</span>
                    </a>
                @endif

                <div class="pt-4 mt-4 border-t border-slate-200/70">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-[#191C1E] transition-all">
                        <span class="material-symbols-outlined text-[19px]">travel_explore</span>
                        <span>Public Marketplace</span>
                    </a>
                </div>
            </nav>

            {{-- Footer User Card --}}
            @if($authUser)
                <div class="p-3 border-t border-slate-200/80 bg-slate-50/70">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-[#00A859] text-white flex items-center justify-center font-display font-bold text-xs shrink-0">
                                {{ strtoupper(mb_substr($authUser->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-[#191C1E] truncate">{{ $authUser->name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">Signup: {{ ucfirst($authUser->signup_persona) }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" title="Sign out" aria-label="Sign out" class="p-1.5 rounded-lg text-slate-500 hover:text-[#E01E26] hover:bg-rose-50 transition-colors">
                                <span class="material-symbols-outlined text-[18px]">logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </aside>

        {{-- Main Workspace Column --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Topbar --}}
            <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        aria-label="Open navigation menu"
                        :aria-expanded="sidebarOpen.toString()"
                        class="lg:hidden p-2 -ml-1 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        <span class="material-symbols-outlined text-[20px]">menu</span>
                    </button>
                    <div class="min-w-0">
                        <h1 class="font-display text-base sm:text-lg font-bold tracking-tight text-[#191C1E] truncate">
                            @yield('page_title', 'Workspace')
                        </h1>
                        @hasSection('page_subtitle')
                            <p class="hidden sm:block text-xs text-slate-500 truncate">@yield('page_subtitle')</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    @yield('header_actions')

                    {{-- Multi-Persona Switcher --}}
                    @if($authUser)
                        <div class="relative" x-data="{ open: false }">
                            <button
                                type="button"
                                @click="open = !open"
                                @click.outside="open = false"
                                aria-label="Switch active persona"
                                :aria-expanded="open.toString()"
                                class="inline-flex items-center gap-2 h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-[#191C1E] shadow-2xs transition-all active:scale-[0.98]"
                            >
                                <span class="w-2 h-2 rounded-full bg-[#00A859]"></span>
                                <span class="hidden sm:inline text-slate-500 font-medium">Mode:</span>
                                <span class="text-[#006D38]">{{ $personaLabels[$activePersona]['label'] ?? ucfirst($activePersona) }}</span>
                                <span class="material-symbols-outlined text-[16px] text-slate-400">expand_more</span>
                            </button>

                            <div
                                x-show="open"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute right-0 mt-2 w-72 rounded-xl border border-slate-200 bg-white shadow-xl p-2 z-50"
                                style="display: none;"
                            >
                                <div class="px-2.5 py-2 border-b border-slate-100 mb-1.5 flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Persona Switcher</span>
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                        Origin: {{ ucfirst($authUser->signup_persona) }}
                                    </span>
                                </div>

                                @foreach($personaLabels as $personaKey => $meta)
                                    @php
                                        $isCurrent = $activePersona === $personaKey;
                                        $isActivated = in_array($personaKey, $activePersonasList, true);
                                    @endphp
                                    <form method="POST" action="{{ route('persona.switch') }}">
                                        @csrf
                                        <input type="hidden" name="persona" value="{{ $personaKey }}">
                                        <button
                                            type="submit"
                                            class="w-full flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg text-left transition-colors {{ $isCurrent ? 'bg-emerald-50 text-[#006D38]' : 'hover:bg-slate-50 text-slate-700' }}"
                                        >
                                            <div class="flex items-center gap-2.5">
                                                <span class="material-symbols-outlined text-[18px] {{ $isCurrent ? 'text-[#00A859]' : 'text-slate-400' }}">{{ $meta['icon'] }}</span>
                                                <div>
                                                    <p class="text-xs font-semibold">{{ $meta['label'] }}</p>
                                                    <p class="text-[11px] text-slate-500">{{ $meta['sub'] }}</p>
                                                </div>
                                            </div>
                                            @if($isCurrent)
                                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-[#00A859] text-white">Active</span>
                                            @elseif($isActivated)
                                                <span class="text-[10px] font-semibold text-slate-500">Switch</span>
                                            @else
                                                <span class="text-[10px] font-semibold text-[#7F5700] bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">Activate</span>
                                            @endif
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </div>

                        {{-- Notifications Bell --}}
                        <div class="relative" x-data="{ bellOpen: false }">
                            <button
                                type="button"
                                @click="bellOpen = !bellOpen"
                                @click.outside="bellOpen = false"
                                aria-label="Notifications"
                                :aria-expanded="bellOpen.toString()"
                                class="relative h-9 w-9 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 flex items-center justify-center text-slate-600 transition-all active:scale-[0.98]"
                            >
                                <span class="material-symbols-outlined text-[20px]">notifications</span>
                                @if($unreadCount > 0)
                                    <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#E01E26] text-white text-[10px] font-bold flex items-center justify-center tabular-nums">
                                        {{ $unreadCount }}
                                    </span>
                                @endif
                            </button>

                            <div
                                x-show="bellOpen"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute right-0 mt-2 w-80 sm:w-96 rounded-xl border border-slate-200 bg-white shadow-xl overflow-hidden z-50"
                                style="display: none;"
                            >
                                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Notifications</span>
                                    @if($unreadCount > 0)
                                        <form method="POST" action="{{ route('notifications.read_all') }}">
                                            @csrf
                                            <button type="submit" class="text-xs font-semibold text-[#00A859] hover:text-[#006D38]">
                                                Mark all read
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                    @forelse($unreadNotifications as $notif)
                                        <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                            @csrf
                                            <button type="submit" class="w-full text-left px-4 py-3 hover:bg-slate-50 transition-colors flex items-start gap-2.5 {{ $notif->read_at === null ? 'bg-emerald-50/40' : '' }}">
                                                <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $notif->read_at === null ? 'bg-[#00A859]' : 'bg-slate-300' }}"></span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-xs font-semibold text-[#191C1E]">{{ data_get($notif->data, 'title', 'Workspace Update') }}</p>
                                                    <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ data_get($notif->data, 'body') }}</p>
                                                    <p class="text-[10px] text-slate-400 mt-1">{{ $notif->created_at?->diffForHumans() }}</p>
                                                </div>
                                            </button>
                                        </form>
                                    @empty
                                        <div class="px-4 py-8 text-center">
                                            <span class="material-symbols-outlined text-[28px] text-slate-300">notifications_off</span>
                                            <p class="text-xs text-slate-500 mt-1">You're all caught up.</p>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </header>

            {{-- Main Content --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1440px] w-full mx-auto space-y-6">
                {{-- Flash Status Banner --}}
                @if(session('status'))
                    <div data-motion-hero class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 flex items-center justify-between gap-3 text-sm text-[#006D38]">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[19px] text-[#00A859]">check_circle</span>
                            <span class="font-medium">{{ session('status') }}</span>
                        </div>
                    </div>
                @endif

                {{-- Validation Errors Banner --}}
                @if($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-[#B8141B]">
                        <div class="flex items-center gap-2 font-semibold mb-1">
                            <span class="material-symbols-outlined text-[18px] text-[#E01E26]">error</span>
                            <span>Please check the following issues:</span>
                        </div>
                        <ul class="list-disc pl-6 space-y-0.5 text-xs">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
