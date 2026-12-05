@inject('adminNavStats', 'App\Modules\Admin\Services\AdminDashboardService')
@inject('notificationBadgeService', 'App\Modules\Notifications\Services\NotificationService')
@php
    $navBadges = $adminNavStats->sidebarBadges();
    $unreadNotifications = auth()->check() ? $notificationBadgeService->unreadCountFor(auth()->user()) : 0;

    $navGroups = [
        [
            'label' => 'Platform Overview',
            'items' => [
                ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'space_dashboard', 'badge' => null],
            ],
        ],
        [
            'label' => 'Trust & Moderation',
            'items' => [
                ['route' => 'admin.listings.index', 'label' => 'Listing Moderation', 'icon' => 'fact_check', 'badge' => $navBadges['pending_listings'] ?: null, 'badgeTone' => 'amber'],
                ['route' => 'admin.verifications.index', 'label' => 'Verification Queue', 'icon' => 'verified_user', 'badge' => $navBadges['pending_verifications'] ?: null, 'badgeTone' => 'amber'],
                ['route' => 'admin.reports.index', 'label' => 'Reports & Complaints', 'icon' => 'flag', 'badge' => $navBadges['open_reports'] ?: null, 'badgeTone' => 'red'],
            ],
        ],
        [
            'label' => 'Ecosystem Directory',
            'items' => [
                ['route' => 'admin.users.index', 'label' => 'Users & Personas', 'icon' => 'group', 'badge' => null],
                ['route' => 'admin.organizations.index', 'label' => 'Organizations', 'icon' => 'corporate_fare', 'badge' => null],
                ['route' => 'admin.taxonomy.index', 'label' => 'Categories & Locations', 'icon' => 'category', 'badge' => null],
            ],
        ],
        [
            'label' => 'Revenue & Ads',
            'items' => [
                ['route' => 'admin.ads.index', 'label' => 'Native Ad Approvals', 'icon' => 'campaign', 'badge' => $navBadges['pending_ads'] ?: null, 'badgeTone' => 'amber'],
                ['route' => 'admin.transactions.index', 'label' => 'Transactions & Reversals', 'icon' => 'receipt_long', 'badge' => null],
                ['route' => 'admin.commissions.index', 'label' => 'Commission Oversight', 'icon' => 'payments', 'badge' => $navBadges['pending_commissions'] ?: null, 'badgeTone' => 'emerald'],
                ['route' => 'admin.subscriptions.index', 'label' => 'Subscriptions & Plans', 'icon' => 'workspace_premium', 'badge' => null],
            ],
        ],
        [
            'label' => 'Governance & Tools',
            'items' => [
                ['route' => 'admin.settings.index', 'label' => 'Global Settings & Flags', 'icon' => 'tune', 'badge' => null],
                ['route' => 'admin.gtm.index', 'label' => 'GTM & Tracking Center', 'icon' => 'analytics', 'badge' => null],
                ['route' => 'admin.audit-logs.index', 'label' => 'Audit & Security Logs', 'icon' => 'security', 'badge' => null],
                ['route' => 'notifications.index', 'label' => 'Notification Center', 'icon' => 'notifications', 'badge' => $unreadNotifications ?: null, 'badgeTone' => 'emerald'],
                ['route' => 'ads.campaigns.index', 'label' => 'Ad Campaign Studio', 'icon' => 'ads_click', 'badge' => null],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html class="scroll-smooth" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Control Panel — findmyproperties.xyz')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --fmp-emerald: #00A859;
            --fmp-emerald-dark: #006D38;
            --fmp-amber: #F2A900;
            --fmp-red: #E01E26;
            --fmp-canvas: #F8F9FC;
            --fmp-card: #FFFFFF;
            --fmp-ink: #191C1E;
            --fmp-muted: #64748B;
            --fmp-border: #E2E8F0;
        }
        body {
            background-color: var(--fmp-canvas);
            color: var(--fmp-ink);
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
        }
        .font-display-num {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            font-variant-numeric: tabular-nums;
        }
        [x-cloak] { display: none !important; }
        .shadcn-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 0.75rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .shadcn-table-wrap {
            overflow-x: auto;
            border: 1px solid #E2E8F0;
            border-radius: 0.75rem;
            background: #FFFFFF;
        }
        .shadcn-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.875rem;
        }
        .shadcn-table thead th {
            background: #F8FAFC;
            border-bottom: 1px solid #E2E8F0;
            padding: 0.75rem 1rem;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #475569;
            white-space: nowrap;
        }
        .shadcn-table tbody td {
            padding: 0.875rem 1rem;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }
        .shadcn-table tbody tr:last-child td {
            border-bottom: none;
        }
        .shadcn-table tbody tr:hover {
            background-color: #F8FAFC;
        }
        .shadcn-input, .shadcn-select, .shadcn-textarea {
            width: 100%;
            border: 1px solid #CBD5E1;
            border-radius: 0.5rem;
            background: #FFFFFF;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            color: #191C1E;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        .shadcn-input:focus, .shadcn-select:focus, .shadcn-textarea:focus {
            outline: none;
            border-color: #00A859;
            box-shadow: 0 0 0 3px rgba(0, 168, 89, 0.14);
        }
        .shadcn-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            border-radius: 0.5rem;
            padding: 0.5rem 0.875rem;
            font-size: 0.8125rem;
            font-weight: 600;
            line-height: 1.25;
            cursor: pointer;
            transition: transform 120ms ease, background-color 150ms ease, border-color 150ms ease;
            white-space: nowrap;
        }
        .shadcn-btn:active {
            transform: scale(0.98);
        }
        .shadcn-btn-primary {
            background: #00A859;
            color: #FFFFFF;
            border: 1px solid #00A859;
        }
        .shadcn-btn-primary:hover {
            background: #008E4B;
        }
        .shadcn-btn-secondary {
            background: #FFFFFF;
            color: #191C1E;
            border: 1px solid #CBD5E1;
        }
        .shadcn-btn-secondary:hover {
            background: #F8FAFC;
        }
        .shadcn-btn-amber {
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #FDE68A;
        }
        .shadcn-btn-amber:hover {
            background: #FDE68A;
        }
        .shadcn-btn-danger {
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }
        .shadcn-btn-danger:hover {
            background: #FECACA;
        }
        .shadcn-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            border-radius: 9999px;
            padding: 0.1875rem 0.625rem;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.25;
            white-space: nowrap;
        }
        .badge-emerald { background: #DCFCE7; color: #006D38; }
        .badge-amber { background: #FEF3C7; color: #92400E; }
        .badge-red { background: #FEE2E2; color: #B91C1C; }
        .badge-slate { background: #F1F5F9; color: #334155; }
        .badge-blue { background: #DBEAFE; color: #1D4ED8; }
        .admin-shell {
            display: flex;
            min-height: 100vh;
        }
        .admin-sidebar {
            width: 16.5rem;
            flex-shrink: 0;
            background: #FFFFFF;
            border-right: 1px solid #E2E8F0;
        }
        .admin-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
    </style>
    @stack('styles')
</head>
<body class="antialiased" x-data="{ mobileSidebarOpen: false }">
    <div class="admin-shell">
        {{-- Mobile Sidebar Overlay --}}
        <div
            x-cloak
            x-show="mobileSidebarOpen"
            x-transition.opacity
            @click="mobileSidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs lg:hidden"
        ></div>

        {{-- Sidebar Navigation --}}
        <aside
            id="adminSidebar"
            :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="admin-sidebar fixed inset-y-0 left-0 z-50 flex flex-col transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen"
        >
            {{-- Brand Lockup --}}
            <div class="flex h-16 items-center justify-between border-b border-slate-200 px-4">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ asset('images/logo.jpg') }}" alt="FindMyProperties.xyz logo" class="h-9 w-9 rounded-lg object-cover border border-slate-200 shrink-0">
                    <div class="min-w-0">
                        <div class="font-display-num text-sm font-bold tracking-tight text-[#191C1E] truncate">
                            findmyproperties<span class="text-[#00A859]">.xyz</span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="inline-block h-1.5 w-1.5 rounded-full bg-[#00A859]"></span>
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Admin Console</span>
                        </div>
                    </div>
                </a>
                <button
                    type="button"
                    @click="mobileSidebarOpen = false"
                    aria-label="Close sidebar"
                    class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden"
                >
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            {{-- Nav Groups --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Platform Admin Navigation">
                @foreach ($navGroups as $group)
                    <div>
                        <div class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ $group['label'] }}
                        </div>
                        <div class="space-y-0.5">
                            @foreach ($group['items'] as $item)
                                @php
                                    $isActive = request()->routeIs($item['route']) || request()->routeIs(str_replace('.index', '.*', $item['route']));
                                @endphp
                                <a
                                    href="{{ route($item['route']) }}"
                                    class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-[13px] font-medium transition-colors {{ $isActive ? 'bg-[#00A859]/10 text-[#006D38] font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-[#191C1E]' }}"
                                >
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <span class="material-symbols-outlined text-[18px] {{ $isActive ? 'text-[#00A859]' : 'text-slate-400' }}">{{ $item['icon'] }}</span>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    @if (! empty($item['badge']))
                                        @php
                                            $tone = match($item['badgeTone'] ?? 'slate') {
                                                'red' => 'bg-[#E01E26] text-white',
                                                'amber' => 'bg-[#F2A900] text-[#191C1E]',
                                                'emerald' => 'bg-[#00A859] text-white',
                                                default => 'bg-slate-200 text-slate-700',
                                            };
                                        @endphp
                                        <span class="inline-flex min-w-5 h-5 items-center justify-center rounded-full px-1.5 text-[11px] font-bold font-display-num {{ $tone }}">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            {{-- Footer / Marketplace Link --}}
            <div class="border-t border-slate-200 p-3 space-y-2">
                <a
                    href="{{ Route::has('listings.index') ? route('listings.index') : url('/') }}"
                    class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100 transition-colors"
                >
                    <span class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[16px] text-[#00A859]">public</span>
                        <span>View Live Portal</span>
                    </span>
                    <span class="material-symbols-outlined text-[15px] text-slate-400">open_in_new</span>
                </a>
                <a
                    href="{{ route('seo.sitemap') }}"
                    target="_blank"
                    class="flex items-center justify-between rounded-lg px-3 py-1.5 text-[11px] font-medium text-slate-500 hover:text-[#006D38]"
                >
                    <span>Dynamic XML Sitemap</span>
                    <span>/sitemap.xml</span>
                </a>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="admin-main">
            {{-- Top Header Bar --}}
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/90 px-4 sm:px-6 backdrop-blur-md">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="mobileSidebarOpen = true"
                        aria-controls="adminSidebar"
                        :aria-expanded="mobileSidebarOpen.toString()"
                        aria-label="Open admin navigation"
                        class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-100 lg:hidden"
                    >
                        <span class="material-symbols-outlined text-[20px]">menu</span>
                    </button>
                    <div class="min-w-0">
                        <h1 class="font-display-num text-base sm:text-lg font-bold tracking-tight text-[#191C1E] truncate">
                            @yield('page_title', 'Platform Control Center')
                        </h1>
                        @hasSection('page_subtitle')
                            <p class="text-xs text-slate-500 truncate">@yield('page_subtitle')</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden md:inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-[#006D38]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#00A859]"></span>
                        Zero Third-Party Ads
                    </span>

                    <a
                        href="{{ route('notifications.index') }}"
                        aria-label="Notifications"
                        class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 transition-colors"
                    >
                        <span class="material-symbols-outlined text-[20px]">notifications</span>
                        @if ($unreadNotifications > 0)
                            <span class="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#E01E26] px-1 text-[10px] font-bold text-white">
                                {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                            </span>
                        @endif
                    </a>

                    @auth
                        <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5">
                            <div class="flex h-7 w-7 items-center justify-center rounded-full bg-[#00A859] text-xs font-bold text-white shrink-0">
                                {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <div class="hidden sm:block text-left leading-tight">
                                <div class="text-xs font-semibold text-[#191C1E] max-w-[140px] truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[10px] font-medium uppercase tracking-wider text-[#006D38]">
                                    {{ str_replace('_', ' ', auth()->user()->platform_role ?? 'platform_admin') }}
                                </div>
                            </div>
                        </div>

                        @if (Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="shadcn-btn shadcn-btn-secondary px-2.5 py-1.5 text-xs" title="Sign out">
                                    <span class="material-symbols-outlined text-[16px]">logout</span>
                                    <span class="hidden md:inline">Sign Out</span>
                                </button>
                            </form>
                        @endif
                    @endauth
                </div>
            </header>

            {{-- Main Body --}}
            <main class="flex-1 p-4 sm:p-6 max-w-[1440px] w-full mx-auto space-y-6">
                {{-- Flash Messages --}}
                @if (session('success'))
                    <div x-data="{ open: true }" x-show="open" class="flex items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-[#006D38]">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-[#00A859]">check_circle</span>
                            <span class="font-medium">{{ session('success') }}</span>
                        </div>
                        <button type="button" @click="open = false" class="text-emerald-700 hover:text-emerald-900">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </button>
                    </div>
                @endif

                @if (session('error'))
                    <div x-data="{ open: true }" x-show="open" class="flex items-center justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#B91C1C]">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-[#E01E26]">error</span>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                        <button type="button" @click="open = false" class="text-red-700 hover:text-red-900">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#B91C1C]">
                        <div class="font-semibold mb-1">Please fix the following errors:</div>
                        <ul class="list-disc pl-5 space-y-0.5 text-xs">
                            @foreach ($errors->all() as $error)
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
