@props([
    'variant' => 'home',
    'activeNav' => 'buy',
    'savedCount' => 0,
])

@php
    $buyUrl = route('listings.index', ['intent' => 'buy']);
    $rentUrl = route('listings.index', ['intent' => 'rent']);
    $newProjectsUrl = route('listings.index', ['construction_status' => 'under_construction']);
    $commercialUrl = route('listings.index', ['intent' => 'commercial']);
    $agentsUrl = \Illuminate\Support\Facades\Route::has('agents.index')
        ? route('agents.index')
        : route('listings.index', ['posted_by' => ['agent']]);
    $adsUrl = \Illuminate\Support\Facades\Route::has('ads.index')
        ? route('ads.index')
        : route('home').'#native-boost';
    $savedUrl = auth()->check()
        ? route('saved.index')
        : (\Illuminate\Support\Facades\Route::has('login') ? route('login') : route('listings.index'));
    $crmUrl = \Illuminate\Support\Facades\Route::has('crm.dashboard')
        ? route('crm.dashboard')
        : (\Illuminate\Support\Facades\Route::has('dashboard')
            ? route('dashboard')
            : (\Illuminate\Support\Facades\Route::has('login') ? route('login') : route('home')));
    $postPropertyUrl = \Illuminate\Support\Facades\Route::has('seller.properties.create')
        ? route('seller.properties.create')
        : (\Illuminate\Support\Facades\Route::has('login') ? route('login') : route('home'));
    $accountUrl = auth()->check()
        ? (\Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : route('saved.index'))
        : (\Illuminate\Support\Facades\Route::has('login') ? route('login') : route('home'));

    $saleMenu = [
        'Residential' => [
            ['label' => 'Apartment / Flat', 'slug' => 'apartment-flat'],
            ['label' => 'Independent House', 'slug' => 'independent-house'],
            ['label' => 'Duplex Home', 'slug' => 'duplex'],
            ['label' => 'Studio Apartment', 'slug' => 'studio-apartment'],
            ['label' => 'Land Sharing Flat', 'slug' => 'land-sharing-flat'],
        ],
        'Commercial' => [
            ['label' => 'Office Space', 'slug' => 'office-space'],
            ['label' => 'Industrial Space', 'slug' => 'industrial-space'],
            ['label' => 'Shop / Showroom', 'slug' => 'shop-showroom'],
        ],
        'Land / Plot' => [
            ['label' => 'Residential Plot', 'slug' => 'residential-plot'],
            ['label' => 'Commercial Plot', 'slug' => 'commercial-plot'],
            ['label' => 'Agriculture Plot', 'slug' => 'agriculture-plot'],
        ],
    ];

    $rentMenu = [
        'Residential' => [
            ['label' => 'Apartment / Flat', 'slug' => 'apartment-flat'],
            ['label' => 'Independent House', 'slug' => 'independent-house'],
            ['label' => 'Duplex Home', 'slug' => 'duplex'],
            ['label' => 'Land Sharing Flat', 'slug' => 'land-sharing-flat'],
            ['label' => 'Studio Apartment', 'slug' => 'studio-apartment'],
            ['label' => 'Sublet / Room', 'slug' => 'sublet-room'],
        ],
        'Commercial' => [
            ['label' => 'Office Space', 'slug' => 'office-space'],
            ['label' => 'Industrial Space', 'slug' => 'industrial-space'],
            ['label' => 'Shop / Showroom', 'slug' => 'shop-showroom'],
        ],
        'Land / Plot' => [
            ['label' => 'Residential Plot', 'slug' => 'residential-plot'],
            ['label' => 'Commercial Plot', 'slug' => 'commercial-plot'],
            ['label' => 'Agriculture Plot', 'slug' => 'agriculture-plot'],
        ],
    ];

    $navLinks = $variant === 'explorer'
        ? [
            ['key' => 'buy', 'label' => 'Buy', 'url' => $buyUrl, 'mega' => 'sale'],
            ['key' => 'for-sale', 'label' => 'For Sale', 'url' => $buyUrl, 'mega' => 'sale'],
            ['key' => 'rent', 'label' => 'For Rent', 'url' => $rentUrl, 'mega' => 'rent'],
            ['key' => 'commercial', 'label' => 'Commercial', 'url' => $commercialUrl, 'mega' => null],
            ['key' => 'new-projects', 'label' => 'New Projects', 'url' => $newProjectsUrl, 'mega' => null],
            ['key' => 'agents', 'label' => 'Agents & Brokers', 'url' => $agentsUrl, 'mega' => null],
            ['key' => 'ads', 'label' => 'Native Ads & Boost', 'url' => $adsUrl, 'mega' => null],
        ]
        : [
            ['key' => 'buy', 'label' => 'Buy', 'url' => $buyUrl, 'mega' => 'sale'],
            ['key' => 'for-sale', 'label' => 'For Sale', 'url' => $buyUrl, 'mega' => 'sale'],
            ['key' => 'rent', 'label' => 'For Rent', 'url' => $rentUrl, 'mega' => 'rent'],
            ['key' => 'new-projects', 'label' => 'New Projects', 'url' => $newProjectsUrl, 'mega' => null],
            ['key' => 'commercial', 'label' => 'Commercial', 'url' => $commercialUrl, 'mega' => null],
            ['key' => 'agents', 'label' => 'Agents & Brokers', 'url' => $agentsUrl, 'mega' => null],
            ['key' => 'ads', 'label' => 'Native Ads & Boost', 'url' => $adsUrl, 'mega' => null],
        ];
@endphp

<header
    x-data="{ mobileMenuOpen: false }"
    class="fixed top-0 left-0 right-0 {{ $variant === 'explorer' ? 'w-full' : '' }} z-50 bg-surface/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
    <div class="h-20 w-full px-3 sm:px-gutter {{ $variant === 'explorer' ? 'md:px-margin' : '' }} flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 shrink-0 min-w-0">
            <button
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-expanded="mobileMenuOpen.toString()"
                aria-controls="mobileMenu"
                aria-label="Toggle Menu"
                class="lg:hidden p-1.5 -ml-1 rounded-xl text-on-surface hover:bg-surface-container transition-colors shrink-0"
                id="mobileMenuBtn"
                type="button">
                <span class="material-symbols-outlined text-[24px]">menu</span>
            </button>

            <a class="flex items-center gap-2 {{ $variant === 'explorer' ? 'group' : '' }} shrink-0" href="{{ route('home') }}">
                <img alt="findmyproperties.xyz logo"
                     class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl object-cover {{ $variant === 'explorer' ? 'shadow-[0_4px_12px_rgba(0,168,89,0.2)]' : 'shadow-sm' }} shrink-0"
                     src="/images/logo.jpg">
                <div class="flex flex-col">
                    <span class="font-headline-sm text-[15px] sm:text-headline-sm text-on-surface tracking-tight leading-none font-bold whitespace-nowrap">findmyproperties<span class="text-primary-container">.xyz</span></span>
                    <span class="hidden sm:block font-label-sm text-[10px] {{ $variant === 'explorer' ? 'text-on-surface-variant' : 'text-outline' }} tracking-wider uppercase mt-0.5 whitespace-nowrap">
                        {{ $variant === 'explorer' ? 'Verified BD Portal' : 'Verified BD Property Portal' }}
                    </span>
                </div>
            </a>

            @if($variant === 'explorer')
                <div class="hidden 2xl:flex items-center gap-1 px-space-sm py-1 bg-surface-container rounded-full text-on-surface-variant">
                    <span class="material-symbols-outlined text-[18px] text-primary-container">location_on</span>
                    <select aria-label="Select Region"
                            onchange="if(this.value){window.location.href=this.value;}"
                            class="bg-transparent font-label-md text-label-md text-on-surface outline-none cursor-pointer pr-2">
                        <option value="{{ route('listings.index', ['district' => 'dhaka-district']) }}" @selected(request('district', 'dhaka-district') === 'dhaka-district')>Dhaka (All Zones)</option>
                        <option value="{{ route('listings.index', ['district' => 'chattogram-district']) }}" @selected(request('district') === 'chattogram-district')>Chattogram (CTG)</option>
                        <option value="{{ route('listings.index', ['district' => 'sylhet-district']) }}" @selected(request('district') === 'sylhet-district')>Sylhet Prime</option>
                        <option value="{{ route('listings.index', ['district' => 'coxs-bazar']) }}" @selected(request('district') === 'coxs-bazar')>Cox's Bazar Resort Zone</option>
                    </select>
                </div>
            @else
                <div class="hidden 2xl:flex items-center bg-surface-container-low px-space-sm py-1 rounded-full shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
                    <span class="material-symbols-outlined text-outline text-[18px] mr-1">location_on</span>
                    <select aria-label="Select City"
                            onchange="if(this.value){window.location.href=this.value;}"
                            class="bg-transparent font-label-md text-label-md text-on-surface focus:outline-none cursor-pointer pr-2">
                        <option value="{{ route('listings.index', ['district' => 'dhaka-district']) }}">Dhaka, Bangladesh</option>
                        <option value="{{ route('listings.index', ['district' => 'chattogram-district']) }}">Chattogram</option>
                        <option value="{{ route('listings.index', ['district' => 'sylhet-district']) }}">Sylhet</option>
                    </select>
                </div>
            @endif
        </div>

        @if($variant === 'explorer')
            <nav aria-label="Primary Navigation" class="hidden lg:flex items-center gap-1.5 xl:gap-space-sm font-label-md text-[12.5px] xl:text-[13px] whitespace-nowrap">
                @foreach($navLinks as $link)
                    @if(!empty($link['mega']))
                        @php $menuData = $link['mega'] === 'sale' ? $saleMenu : $rentMenu; $menuIntent = $link['mega'] === 'sale' ? 'buy' : 'rent'; @endphp
                        <div class="relative group py-2">
                            <a @if($activeNav === $link['key']) aria-current="page" @endif
                               class="inline-flex items-center gap-0.5 transition-colors py-1 whitespace-nowrap {{ $activeNav === $link['key'] ? 'text-primary font-bold' : 'text-on-surface-variant hover:text-on-surface' }}"
                               href="{{ $link['url'] }}">
                                <span>{{ $link['label'] }}</span>
                                <span class="material-symbols-outlined text-[15px] opacity-70">expand_more</span>
                            </a>
                            <div class="hidden group-hover:block absolute left-0 top-full pt-1 z-50 w-[560px]">
                                <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 shadow-[0_20px_40px_-12px_rgba(25,28,30,0.14)] p-5 grid grid-cols-3 gap-5">
                                    @foreach($menuData as $groupTitle => $items)
                                        <div>
                                            <div class="font-label-sm text-[11px] font-bold uppercase tracking-wider text-primary mb-2.5 pb-1.5 border-b border-surface-container">{{ $groupTitle }}</div>
                                            <ul class="space-y-1.5">
                                                @foreach($items as $item)
                                                    <li>
                                                        <a href="{{ route('listings.index', ['intent' => $menuIntent, 'category' => $item['slug']]) }}"
                                                           class="block text-[13px] text-on-surface-variant hover:text-primary-container hover:translate-x-0.5 transition-all whitespace-normal">
                                                            {{ $item['label'] }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <a @if($activeNav === $link['key']) aria-current="page" @endif
                           class="transition-colors py-1 whitespace-nowrap {{ $activeNav === $link['key'] ? 'text-primary font-bold' : 'text-on-surface-variant hover:text-on-surface' }}"
                           href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                    @endif
                @endforeach
            </nav>
        @else
            <nav aria-label="Primary Navigation" class="hidden lg:flex items-center gap-0.5 xl:gap-1 whitespace-nowrap">
                @foreach($navLinks as $link)
                    @if(!empty($link['mega']))
                        @php $menuData = $link['mega'] === 'sale' ? $saleMenu : $rentMenu; $menuIntent = $link['mega'] === 'sale' ? 'buy' : 'rent'; @endphp
                        <div class="relative group py-2">
                            <a @if($activeNav === $link['key']) aria-current="page" @endif
                               class="inline-flex items-center gap-0.5 px-2.5 xl:px-3 py-space-xs font-label-md text-[12.5px] xl:text-[13px] transition-colors whitespace-nowrap {{ $activeNav === $link['key'] ? 'bg-primary-container text-on-primary rounded-full' : 'text-on-surface-variant hover:text-on-surface' }}"
                               href="{{ $link['url'] }}">
                                <span>{{ $link['label'] }}</span>
                                <span class="material-symbols-outlined text-[15px] opacity-80">expand_more</span>
                            </a>
                            <div class="hidden group-hover:block absolute left-0 top-full pt-1 z-50 w-[560px]">
                                <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 shadow-[0_20px_40px_-12px_rgba(25,28,30,0.14)] p-5 grid grid-cols-3 gap-5">
                                    @foreach($menuData as $groupTitle => $items)
                                        <div>
                                            <div class="font-label-sm text-[11px] font-bold uppercase tracking-wider text-primary mb-2.5 pb-1.5 border-b border-surface-container">{{ $groupTitle }}</div>
                                            <ul class="space-y-1.5">
                                                @foreach($items as $item)
                                                    <li>
                                                        <a href="{{ route('listings.index', ['intent' => $menuIntent, 'category' => $item['slug']]) }}"
                                                           class="block text-[13px] text-on-surface-variant hover:text-primary-container hover:translate-x-0.5 transition-all whitespace-normal">
                                                            {{ $item['label'] }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <a @if($activeNav === $link['key']) aria-current="page" @endif
                           class="px-2.5 xl:px-3 py-space-xs font-label-md text-[12.5px] xl:text-[13px] transition-colors whitespace-nowrap {{ $activeNav === $link['key'] ? 'bg-primary-container text-on-primary rounded-full' : 'text-on-surface-variant hover:text-on-surface' }}"
                           href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                    @endif
                @endforeach
            </nav>
        @endif

        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            <x-layout.persona-switcher :variant="$variant" />

            @if($variant === 'explorer')
                <a aria-label="Saved Properties"
                   class="hidden sm:flex relative p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all items-center justify-center shrink-0"
                   href="{{ $savedUrl }}">
                    <span class="material-symbols-outlined text-[22px]">favorite</span>
                    <span data-saved-count class="absolute -top-0.5 -right-0.5 w-4 h-4 rounded-full bg-highlight-red text-on-error font-label-sm text-[10px] flex items-center justify-center font-bold">{{ $savedCount }}</span>
                </a>
                <a class="hidden 2xl:flex items-center gap-1.5 px-3 py-2 rounded-xl font-label-md text-[13px] text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all whitespace-nowrap"
                   href="{{ $crmUrl }}">
                    <span class="material-symbols-outlined text-[20px]">hub</span>
                    <span>My Portal CRM</span>
                </a>
                <a class="h-9 sm:h-10 px-2.5 sm:px-4 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-md text-xs sm:text-[13px] flex items-center gap-1 transition-all shadow-[0_4px_12px_rgba(0,168,89,0.25)] hover:shadow-none whitespace-nowrap shrink-0"
                   href="{{ $postPropertyUrl }}">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span class="hidden sm:inline">Post Property</span>
                    <span class="sm:hidden">Post</span>
                </a>
                <a aria-label="{{ auth()->check() ? auth()->user()->name : 'Sign in' }}"
                   href="{{ $accountUrl }}"
                   class="w-8 h-8 rounded-full bg-primary flex items-center justify-center shrink-0 hover:opacity-90 transition-opacity">
                    <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
                </a>
            @else
                <a class="hidden md:flex items-center gap-1 px-2 py-space-xs text-on-surface-variant hover:text-on-surface transition-colors font-label-md text-[13px] whitespace-nowrap"
                   href="{{ $savedUrl }}">
                    <span class="material-symbols-outlined text-[20px] text-outline">bookmark</span>
                    <span class="hidden 2xl:inline">Saved (<span data-saved-count>{{ $savedCount }}</span>)</span>
                </a>
                <a class="hidden 2xl:flex items-center gap-1 px-2 py-space-xs text-on-surface-variant hover:text-on-surface transition-colors font-label-md text-[13px] whitespace-nowrap"
                   href="{{ $crmUrl }}">
                    <span class="material-symbols-outlined text-[20px] text-outline">dashboard</span>
                    <span>My Portal CRM</span>
                </a>
                <a class="flex items-center gap-1 bg-primary-container text-on-primary hover:bg-primary px-2.5 sm:px-space-md py-1.5 sm:py-space-xs rounded-full font-label-md text-xs sm:text-[13px] transition-all shadow-[0_4px_12px_rgba(0,168,89,0.28)] whitespace-nowrap shrink-0"
                   href="{{ $postPropertyUrl }}">
                    <span class="material-symbols-outlined text-[16px] sm:text-[18px]">add</span>
                    <span class="hidden sm:inline">Post Property</span>
                    <span class="sm:hidden">Post</span>
                </a>
                <a aria-label="{{ auth()->check() ? auth()->user()->name : 'Sign in' }}"
                   href="{{ $accountUrl }}"
                   class="w-8 h-8 rounded-full bg-primary-container flex items-center justify-center shrink-0 hover:opacity-90 transition-opacity">
                    <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
                </a>
            @endif
        </div>
    </div>

    <x-layout.mobile-drawer
        :variant="$variant"
        :active-nav="$activeNav"
        :saved-count="$savedCount"
        :nav-links="$navLinks"
        :sale-menu="$saleMenu"
        :rent-menu="$rentMenu"
        :crm-url="$crmUrl"
        :saved-url="$savedUrl"
    />
</header>
