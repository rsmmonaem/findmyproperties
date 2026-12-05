@extends('layouts.app')

@section('title', 'Verified Property Explorer | findmyproperties.xyz')
@section('meta_description', 'Search verified properties for sale, rent, commercial spaces, land plots, and shared living across Dhaka, Chattogram, and Sylhet.')

@push('meta')
    <link rel="canonical" href="{{ route('listings.index') }}">
    @if($isNoIndex)
        <meta name="robots" content="noindex, follow">
    @endif
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
@php
    use App\Modules\Marketplace\Support\PriceFormatter;
    $currentIntent = $criteria->intent ?? 'buy';
    $activeNav = match ($currentIntent) {
        'rent', 'lease' => 'rent',
        'commercial' => 'commercial',
        default => $criteria->constructionStatus === 'under_construction' ? 'new-projects' : 'buy',
    };
    $bnTotal = PriceFormatter::toBengaliDigits(number_format($properties->total()));
    $bnCurrentPage = PriceFormatter::toBengaliDigits($properties->currentPage());
    $bnLastPage = PriceFormatter::toBengaliDigits(max(1, $properties->lastPage()));

    $buildUrlWithoutPill = function (array $pill): string {
        $params = request()->query();
        $key = $pill['key'];
        if ($key === 'price') {
            unset($params['min_price'], $params['max_price'], $params['budget']);
        } elseif ($key === 'size') {
            unset($params['min_size'], $params['max_size']);
        } elseif ($key === 'areas' && isset($params['areas']) && is_array($params['areas'])) {
            $params['areas'] = array_values(array_filter($params['areas'], fn ($v) => $v !== $pill['value']));
            if ($params['areas'] === []) unset($params['areas']);
            unset($params['area']);
        } elseif ($key === 'areas') {
            unset($params['area'], $params['areas']);
        } else {
            unset($params[$key]);
        }
        unset($params['page']);

        return route('listings.index', $params);
    };
@endphp

<x-layout.header variant="explorer" :active-nav="$activeNav" :saved-count="$userSavedCount" />

<main class="w-full pt-20 bg-surface">
    <div class="flex flex-col w-full">
        <!-- Top Command & Mode Switcher Bar -->
        <section class="w-full bg-surface-container-lowest shadow-[0_2px_12px_rgba(25,28,30,0.03)] px-gutter-mobile md:px-margin py-space-lg">
            <div class="max-w-[1440px] mx-auto flex flex-col gap-space-md">
                <!-- Breadcrumb & Micro Counters -->
                <div class="flex flex-wrap items-center justify-between gap-space-sm">
                    <nav aria-label="Breadcrumb" class="flex items-center gap-2 font-label-sm text-label-sm text-on-surface-variant">
                        <a class="hover:text-primary transition-colors" href="{{ route('home') }}">Home</a>
                        <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                        <a class="hover:text-primary transition-colors" href="{{ route('listings.index') }}">Bangladesh Metro</a>
                        <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                        <span class="text-on-surface font-semibold">Properties for Sale &amp; Rent</span>
                    </nav>
                    <div class="flex items-center gap-space-sm">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-primary font-bold">
                            <span class="w-2 h-2 rounded-full bg-primary-container animate-ping"></span>
                            ২৪ ঘন্টা ভেরিফিকেশন অ্যাক্টিভ
                        </span>
                        <span class="hidden sm:inline-flex items-center gap-1 px-3 py-1 rounded-full bg-secondary-container/20 text-on-secondary-container font-label-sm text-label-sm font-semibold">
                            <span class="material-symbols-outlined text-[15px]">verified</span>
                            Escrow Protected
                        </span>
                    </div>
                </div>

                <!-- Main Heading & Brand Identity Accent -->
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2.5 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-[11px] tracking-wider uppercase font-bold">BANGLADESH REAL ESTATE DIRECTORY</span>
                            <span class="text-highlight-red font-headline-sm text-xs font-bold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-highlight-red"></span> LIVE DISCOVERY
                            </span>
                        </div>
                        <h1 data-motion-hero class="font-headline-lg text-headline-lg text-on-surface tracking-tight">
                            ঢাকা ও আশেপাশের <span class="text-primary-container">ভেরিফাইড প্রপার্টি</span> এক্সপ্লোরার
                        </h1>
                        <p data-motion-hero class="font-body-sm text-body-sm text-on-surface-variant mt-1">
                            সরাসরি মালিক, অনুমোদিত রিয়েল এস্টেট ডেভেলপার ও ভেরিফাইড ব্রোকারদের একক নেটওয়ার্ক
                        </p>
                    </div>

                    <!-- Mode Pill Switcher -->
                    <div class="flex items-center bg-surface-container p-1 rounded-full overflow-x-auto shadow-inner border border-outline-variant/30" id="topModeTabs">
                        @php
                            $modes = [
                                ['key' => 'buy', 'icon' => 'gavel', 'label' => 'Buy (ক্রয়)', 'count' => $modeCounts['buy'] ?? 0],
                                ['key' => 'rent', 'icon' => 'key', 'label' => 'Rent (ভাড়া)', 'count' => $modeCounts['rent'] ?? 0],
                                ['key' => 'roommates', 'icon' => 'group', 'label' => 'Roommates (রুমমেট)', 'count' => $modeCounts['roommates'] ?? 0],
                                ['key' => 'commercial', 'icon' => 'domain', 'label' => 'Commercial', 'count' => $modeCounts['commercial'] ?? 0],
                            ];
                        @endphp
                        @foreach($modes as $modeItem)
                            @php
                                $isModeActive = ($criteria->intent === $modeItem['key'])
                                    || ($criteria->intent === null && $modeItem['key'] === 'buy')
                                    || ($criteria->intent === 'sell' && $modeItem['key'] === 'buy')
                                    || ($criteria->intent === 'lease' && $modeItem['key'] === 'rent')
                                    || ($criteria->intent === 'roommate' && $modeItem['key'] === 'roommates');
                                $modeUrl = route('listings.index', array_merge(request()->except(['page', 'mode']), ['intent' => $modeItem['key']]));
                            @endphp
                            <a href="{{ $modeUrl }}"
                               data-mode="{{ $modeItem['key'] }}"
                               class="mode-tab-btn px-5 py-2.5 rounded-full font-label-md text-label-md flex items-center gap-2 transition-all whitespace-nowrap {{ $isModeActive ? 'bg-primary text-on-primary shadow-[0_2px_8px_rgba(0,109,56,0.3)] font-bold' : 'text-on-surface-variant hover:text-on-surface font-semibold' }}">
                                <span class="material-symbols-outlined text-[18px]">{{ $modeItem['icon'] }}</span>
                                <span>{{ $modeItem['label'] }}</span>
                                @if($modeItem['count'] > 0 || $modeItem['key'] !== 'commercial')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isModeActive ? 'bg-on-primary/20' : 'bg-surface-container-high' }}">
                                        {{ number_format($modeItem['count']) }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Quick Search Bar & Popular Pills -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-sm pt-space-xs">
                    <form action="{{ route('listings.index') }}" method="GET" class="lg:col-span-8 flex items-center bg-surface-container rounded-2xl px-space-md py-2.5 border border-outline-variant/40 focus-within:border-primary-container focus-within:bg-surface-container-lowest transition-all shadow-sm">
                        @if($criteria->intent)
                            <input type="hidden" name="intent" value="{{ $criteria->intent }}">
                        @endif
                        <span class="material-symbols-outlined text-primary-container text-[24px] mr-2">search</span>
                        <input class="w-full bg-transparent font-body-md text-body-md text-on-surface outline-none placeholder:text-on-surface-variant/70"
                               id="globalKeywordSearch"
                               name="q"
                               value="{{ $criteria->keyword }}"
                               placeholder="এলাকা, প্রজেক্ট বা কি-ওয়ার্ড দিয়ে খুঁজুন (যেমন: গুলশান লেকভিউ, ধানমন্ডি ৩ বেড, বসুন্ধরা রেডি ফ্ল্যাট)..."
                               type="text">
                        <button class="hidden sm:flex items-center gap-1 px-3 py-1.5 rounded-xl bg-surface-bright text-on-surface font-label-sm text-label-sm border border-outline-variant/30 hover:bg-surface-container transition-all cursor-pointer shrink-0" type="submit">
                            <span class="material-symbols-outlined text-[16px]">search</span>
                            <span>খুঁজুন</span>
                        </button>
                    </form>
                    <div class="lg:col-span-4 flex items-center gap-2 overflow-x-auto pb-1 lg:pb-0">
                        <span class="font-label-sm text-label-sm text-on-surface-variant shrink-0">পপুলার সার্চ:</span>
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('listings.index', ['q' => 'Dhanmondi']) }}" class="quick-tag px-3 py-1 rounded-full bg-surface-container-low hover:bg-primary-container/10 hover:text-primary font-label-sm text-label-sm text-on-surface-variant transition-all shrink-0">Dhanmondi Lake</a>
                            <a href="{{ route('listings.index', ['q' => 'Gulshan']) }}" class="quick-tag px-3 py-1 rounded-full bg-surface-container-low hover:bg-primary-container/10 hover:text-primary font-label-sm text-label-sm text-on-surface-variant transition-all shrink-0">Gulshan Avenue</a>
                            <a href="{{ route('listings.index', ['q' => 'Bashundhara']) }}" class="quick-tag px-3 py-1 rounded-full bg-surface-container-low hover:bg-primary-container/10 hover:text-primary font-label-sm text-label-sm text-on-surface-variant transition-all shrink-0">Bashundhara R/A</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Two Column Layout: Advanced Filter Console + Results Stream -->
        <section class="w-full px-gutter-mobile md:px-margin py-space-xl">
            <div class="max-w-[1440px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-gutter items-start">
                <x-marketplace.filter-sidebar
                    :criteria="$criteria"
                    :areas="$areas"
                    :categories="$categories"
                    :total-results="$properties->total()"
                />

                <!-- Right Column: Interactive Results Explorer -->
                <div x-data="{ viewMode: 'grid' }" class="lg:col-span-8 xl:col-span-9 flex flex-col gap-space-lg">
                    <!-- Results Stats & Sorter Utility Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm pb-space-sm border-b border-surface-container-high">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-primary-container"></span>
                                <span class="font-headline-sm text-[19px] text-on-surface font-bold" id="resultsCountHeader">
                                    দেখাচ্ছে {{ $bnTotal }} টি ভেরিফাইড প্রপার্টি
                                </span>
                            </div>
                            <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">
                                আপডেট হয়েছে: লাইভ ডেটাবেস • ১০০% যাচাইকৃত দলিল ও মালিকানা
                            </p>
                        </div>

                        <div class="flex items-center gap-space-sm shrink-0">
                            <form action="{{ route('listings.index') }}" method="GET" class="flex items-center bg-surface-container-lowest rounded-xl px-2.5 py-1.5 border border-outline-variant/40 shadow-sm">
                                @foreach(request()->except(['sort', 'page']) as $paramKey => $paramVal)
                                    @if(is_array($paramVal))
                                        @foreach($paramVal as $subVal)
                                            <input type="hidden" name="{{ $paramKey }}[]" value="{{ $subVal }}">
                                        @endforeach
                                    @else
                                        <input type="hidden" name="{{ $paramKey }}" value="{{ $paramVal }}">
                                    @endif
                                @endforeach
                                <span class="font-label-sm text-[11px] text-on-surface-variant mr-1">বাছাই:</span>
                                <select aria-label="Sort properties" name="sort" onchange="this.form.submit()" class="bg-transparent font-label-md text-label-md text-on-surface outline-none cursor-pointer pr-4">
                                    <option value="newest" @selected($criteria->sort === 'newest')>নতুন লিস্টিং (Newest First)</option>
                                    <option value="price_asc" @selected($criteria->sort === 'price_asc')>দাম: কম থেকে বেশি</option>
                                    <option value="price_desc" @selected($criteria->sort === 'price_desc')>দাম: বেশি থেকে কম</option>
                                    <option value="verified_first" @selected($criteria->sort === 'verified_first')>ভেরিফাইড ওনার ফার্স্ট</option>
                                    <option value="featured" @selected($criteria->sort === 'featured')>ফিচার্ড লিস্টিং</option>
                                </select>
                            </form>

                            <!-- View Modes -->
                            <div class="flex items-center bg-surface-container rounded-xl p-0.5 border border-outline-variant/30">
                                <button type="button" aria-label="Grid View" @click="viewMode = 'grid'"
                                        :class="viewMode === 'grid' ? 'bg-surface-container-lowest text-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                                        class="w-8 h-8 rounded-lg flex items-center justify-center cursor-pointer">
                                    <span class="material-symbols-outlined text-[18px]">grid_view</span>
                                </button>
                                <button type="button" aria-label="List View" @click="viewMode = 'list'"
                                        :class="viewMode === 'list' ? 'bg-surface-container-lowest text-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                                        class="w-8 h-8 rounded-lg flex items-center justify-center cursor-pointer">
                                    <span class="material-symbols-outlined text-[18px]">view_list</span>
                                </button>
                                <button type="button" aria-label="Map Coordinates View" @click="viewMode = 'map'"
                                        :class="viewMode === 'map' ? 'bg-surface-container-lowest text-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                                        class="w-8 h-8 rounded-lg flex items-center justify-center cursor-pointer">
                                    <span class="material-symbols-outlined text-[18px]">map</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Active Filter Dismissible Pills -->
                    @if(count($activePills) > 0)
                        <div class="flex flex-wrap items-center gap-2" id="activeFilterPills">
                            <span class="font-label-sm text-label-sm text-on-surface-variant">সক্রিয় ফিল্টার:</span>
                            @foreach($activePills as $pill)
                                <span class="filter-pill inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-low font-label-sm text-label-sm text-on-surface border border-outline-variant/40">
                                    <span>{{ $pill['label'] }}</span>
                                    <a aria-label="Remove {{ $pill['label'] }}" href="{{ $buildUrlWithoutPill($pill) }}" class="remove-pill hover:text-highlight-red text-[14px]">✕</a>
                                </span>
                            @endforeach
                            <a href="{{ route('listings.index') }}" class="font-label-sm text-label-sm text-primary hover:underline ml-1" id="clearAllPillsBtn">মুছে ফেলুন</a>
                        </div>
                    @endif

                    <!-- Clearly Labelled Top Native Ad Slot -->
                    @if($sponsoredTopCreative && $sponsoredTopCreative->property && $properties->currentPage() === 1)
                        @php $adProp = $sponsoredTopCreative->property; @endphp
                        <div class="bg-gradient-to-r from-[#FFFDF8] to-surface-container-lowest rounded-2xl p-space-md border border-secondary-container/50 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
                            <div class="flex items-start gap-space-md">
                                <img src="{{ PriceFormatter::primaryImageUrl($adProp) }}" alt="{{ $adProp->title }}" class="w-20 h-20 rounded-xl object-cover shrink-0">
                                <div>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-secondary-container text-on-secondary-fixed font-label-sm text-[10px] font-bold uppercase mb-1">
                                        <span class="material-symbols-outlined text-[12px]">stars</span>
                                        {{ $sponsoredTopCreative->badge_label }} • NATIVE SPOTLIGHT
                                    </span>
                                    <h3 class="font-headline-sm text-[16px] text-on-surface font-bold leading-snug">
                                        <a href="{{ route('listings.show', $adProp) }}" class="hover:text-primary">{{ $sponsoredTopCreative->headline }}</a>
                                    </h3>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">{{ $sponsoredTopCreative->subheadline }}</p>
                                </div>
                            </div>
                            <a href="{{ route('listings.show', $adProp) }}" class="h-10 px-4 rounded-xl bg-secondary-container hover:bg-secondary-fixed-dim text-on-secondary-container font-label-md text-label-md font-bold flex items-center justify-center gap-1.5 shrink-0 transition-colors">
                                <span>{{ $sponsoredTopCreative->cta_text }}</span>
                                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            </a>
                        </div>
                    @endif

                    <!-- PostGIS Spatial Coordinates View -->
                    <div x-show="viewMode === 'map'" x-cloak class="bg-surface-container-lowest rounded-2xl p-space-lg border border-outline-variant/40 shadow-sm space-y-space-md">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">PostGIS Geo-Location Explorer</h2>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">Click any verified listing below to inspect its exact map coordinates and nearby radius.</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-primary-fixed/40 text-on-primary-fixed font-label-sm text-label-sm font-bold">WGS84 / SRID 4326</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach($properties as $prop)
                                <a href="{{ route('listings.show', $prop) }}#location-map" class="p-3 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="font-label-md text-label-md text-on-surface font-bold truncate">{{ $prop->title }}</div>
                                        <div class="font-body-sm text-body-sm text-on-surface-variant">
                                            {{ $prop->area?->name_en }} • {{ PriceFormatter::formatBdt($prop->asking_price, PriceFormatter::isMonthlyIntent($prop->intent)) }}
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-lg bg-surface-container-lowest font-label-sm text-[11px] text-primary font-semibold shrink-0 tabular-nums">
                                        {{ $prop->latitude ? number_format((float) $prop->latitude, 4).', '.number_format((float) $prop->longitude, 4) : 'Area Centroid' }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Property Grid Container -->
                    @if($properties->isEmpty())
                        <div class="bg-surface-container-lowest rounded-2xl p-space-xl text-center border border-outline-variant/40 shadow-sm">
                            <div class="w-16 h-16 mx-auto rounded-2xl bg-surface-container flex items-center justify-center text-outline mb-space-md">
                                <span class="material-symbols-outlined text-[32px]">search_off</span>
                            </div>
                            <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">কোনো ম্যাচিং প্রপার্টি পাওয়া যায়নি</h2>
                            <p class="font-body-md text-body-md text-on-surface-variant max-w-md mx-auto mt-1">
                                আপনার নির্বাচিত ফিল্টারগুলোর সাথে মিলে এমন কোনো সক্রিয় প্রপার্টি নেই। অনুগ্রহ করে এলাকা বা বাজেট ফিল্টার পরিবর্তন করুন।
                            </p>
                            <div class="mt-space-md flex items-center justify-center gap-3">
                                <a href="{{ route('listings.index') }}" class="px-5 py-2.5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-md text-label-md font-bold transition-all">
                                    Clear All Filters
                                </a>
                                <a href="{{ route('requirements.index') }}" class="px-5 py-2.5 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md font-semibold transition-all">
                                    Post Buyer Requirement
                                </a>
                            </div>
                        </div>
                    @else
                        <div x-show="viewMode !== 'map'"
                             :class="viewMode === 'list' ? 'grid-cols-1' : 'grid-cols-1 md:grid-cols-2'"
                             class="grid gap-space-lg"
                             id="propertiesContainer">
                            @foreach($properties as $index => $property)
                                <x-marketplace.property-card
                                    :property="$property"
                                    variant="explorer"
                                    :is-saved="in_array($property->id, $savedPropertyIds, true)" />

                                @if($index === 3 && $spotlightRequirement)
                                    <!-- Native In-Feed Demand Ad / Verified Buyer Billboard -->
                                    <article class="property-card bg-gradient-to-br from-surface-container-high via-surface-container-lowest to-surface-container rounded-2xl p-space-lg shadow-[0_4px_24px_-4px_rgba(25,28,30,0.08)] border-2 border-primary/20 flex flex-col justify-between md:col-span-2 relative overflow-hidden">
                                        <div class="absolute -right-12 -bottom-12 w-64 h-64 bg-primary/5 rounded-full pointer-events-none"></div>
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm pb-space-sm border-b border-surface-container-highest">
                                            <div class="flex items-center gap-2">
                                                <span class="px-3 py-1 rounded-full bg-highlight-red text-on-error font-label-sm text-[11px] font-bold tracking-wider flex items-center gap-1 shadow-sm">
                                                    <span class="material-symbols-outlined text-[14px]">bolt</span> জরুরি ক্রেতার অনুসন্ধান (URGENT INQUIRY)
                                                </span>
                                                <span class="px-2.5 py-0.5 rounded-full bg-primary-fixed/40 text-on-primary-fixed-variant font-label-sm text-[11px] font-bold">
                                                    {{ ucfirst(str_replace('_', ' ', $spotlightRequirement->payment_method)) }}
                                                </span>
                                            </div>
                                            <span class="font-label-sm text-label-sm text-on-surface-variant font-semibold">ইনকোয়ারি আইডি: #{{ $spotlightRequirement->reference_code }}</span>
                                        </div>
                                        <div class="py-space-md grid grid-cols-1 lg:grid-cols-12 gap-space-md items-center">
                                            <div class="lg:col-span-8 space-y-2">
                                                <h3 class="font-headline-md text-headline-sm text-on-surface font-bold">
                                                    {{ $spotlightRequirement->title }}
                                                </h3>
                                                <p class="font-body-md text-body-md text-on-surface-variant">
                                                    {{ $spotlightRequirement->description }}
                                                </p>
                                                <div class="flex flex-wrap items-center gap-space-md pt-1">
                                                    <div class="flex items-center gap-1 font-headline-sm text-[16px] text-primary font-bold tabular-nums">
                                                        <span class="material-symbols-outlined text-[20px]">payments</span>
                                                        <span>বাজেট: {{ PriceFormatter::formatBdtBn($spotlightRequirement->budget_max, $spotlightRequirement->intent === 'rent') }} পর্যন্ত</span>
                                                    </div>
                                                    <div class="flex items-center gap-1 font-body-sm text-body-sm text-on-surface-variant">
                                                        <span class="material-symbols-outlined text-[18px] text-primary">location_on</span>
                                                        <span>{{ $spotlightRequirement->area?->name_bn ?: $spotlightRequirement->area?->name_en ?? 'Dhaka' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="lg:col-span-4 flex flex-col gap-2">
                                                <a href="{{ route('requirements.index') }}" class="w-full h-12 rounded-xl bg-highlight-red hover:bg-[#c91820] text-on-error font-headline-sm text-[15px] font-bold flex items-center justify-center gap-2 transition-all shadow-[0_4px_16px_rgba(224,30,38,0.3)]">
                                                    <span class="material-symbols-outlined text-[20px]">real_estate_agent</span>
                                                    <span>আপনার প্রপার্টি অফার করুন</span>
                                                </a>
                                                <div class="text-center font-label-sm text-[11px] text-on-surface-variant">
                                                    মালিক ও অথরাইজড ব্রোকার সরাসরি আবেদন করতে পারবেন
                                                </div>
                                            </div>
                                        </div>
                                        <div class="pt-space-xs flex items-center justify-between text-on-surface-variant font-label-sm text-[11px]">
                                            <span class="flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px] text-primary">shield_person</span>
                                                findmyproperties.xyz প্রাইভেসি প্রটেকশন সহ ক্রেতার চাহিদা প্রকাশিত
                                            </span>
                                            <span>স্ট্যাটাস: সক্রিয়</span>
                                        </div>
                                    </article>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    <!-- Pagination & Direct Page Jump -->
                    @if($properties->hasPages())
                        <div class="flex flex-col sm:flex-row items-center justify-between gap-space-md pt-space-lg border-t border-surface-container-high">
                            <div class="font-body-sm text-body-sm text-on-surface-variant">
                                পৃষ্ঠা <span class="font-bold text-on-surface">{{ $bnCurrentPage }}</span> এর <span class="font-bold text-on-surface">{{ $bnLastPage }}</span> (মোট {{ $bnTotal }} টি ফলাফল)
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if($properties->onFirstPage())
                                    <span class="w-10 h-10 rounded-xl bg-surface-container-low text-on-surface opacity-40 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                                    </span>
                                @else
                                    <a aria-label="Previous Page" href="{{ $properties->previousPageUrl() }}" class="w-10 h-10 rounded-xl bg-surface-container-low text-on-surface hover:bg-surface-container flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                                    </a>
                                @endif

                                @for($pageNum = 1; $pageNum <= $properties->lastPage(); $pageNum++)
                                    @if($pageNum === $properties->currentPage())
                                        <span class="w-10 h-10 rounded-xl bg-primary text-on-primary font-label-md text-label-md font-bold flex items-center justify-center">{{ PriceFormatter::toBengaliDigits($pageNum) }}</span>
                                    @elseif($pageNum <= 3 || $pageNum === $properties->lastPage() || abs($pageNum - $properties->currentPage()) <= 1)
                                        <a href="{{ $properties->url($pageNum) }}" class="w-10 h-10 rounded-xl bg-surface-container-low text-on-surface hover:bg-surface-container font-label-md text-label-md flex items-center justify-center">{{ PriceFormatter::toBengaliDigits($pageNum) }}</a>
                                    @endif
                                @endfor

                                @if($properties->hasMorePages())
                                    <a aria-label="Next Page" href="{{ $properties->nextPageUrl() }}" class="w-10 h-10 rounded-xl bg-surface-container-low text-on-surface hover:bg-surface-container flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                                    </a>
                                @else
                                    <span class="w-10 h-10 rounded-xl bg-surface-container-low text-on-surface opacity-40 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Escrow Trust Guarantee Informational Section -->
                    <div class="p-space-lg rounded-2xl bg-surface-container-low flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md mt-space-md border border-outline-variant/30">
                        <div class="flex items-start gap-space-sm max-w-2xl">
                            <div class="w-12 h-12 rounded-2xl bg-primary-container text-on-primary flex items-center justify-center shrink-0 shadow-sm">
                                <span class="material-symbols-outlined text-[26px]">gavel</span>
                            </div>
                            <div>
                                <h2 class="font-headline-sm text-[17px] text-on-surface font-bold">
                                    নিরাপদ লেনদেন ও দলিল যাচাইকরণ নিশ্চয়তা
                                </h2>
                                <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">
                                    findmyproperties.xyz-এর প্রতিটি লিস্টিংয়ের সিএস, এসএ, আরএস ও সিটি জরিপ মিউটেশন যাচাই করা হয়। যেকোনো টোকেন মানি কেন্দ্রীয় এসক্রো সেফগার্ডিং প্রোটোকল মেনে সংরক্ষিত থাকে।
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('requirements.index') }}" class="h-11 px-5 rounded-xl bg-surface-container-lowest text-primary font-label-md text-label-md font-bold hover:bg-surface-bright transition-all shadow-sm border border-outline-variant/40 shrink-0 flex items-center justify-center">
                            আইনি সহায়তা ও চাহিদা বোর্ড
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</main>

<x-layout.footer variant="explorer" />
@endsection

@push('scripts')
<x-marketplace.save-script />
<script>
(function () {
    const filterSidebar = document.getElementById('filterSidebar');
    const mobileFilterOpenBtn = document.getElementById('mobileFilterOpenBtn');
    const mobileFilterCloseBtn = document.getElementById('mobileFilterCloseBtn');

    function openMobileFilters() {
        if (!filterSidebar) return;
        filterSidebar.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        mobileFilterOpenBtn?.setAttribute('aria-expanded', 'true');
        mobileFilterCloseBtn?.focus();
    }

    function closeMobileFilters() {
        if (!filterSidebar) return;
        filterSidebar.classList.add('hidden');
        document.body.style.overflow = '';
        mobileFilterOpenBtn?.setAttribute('aria-expanded', 'false');
    }

    mobileFilterOpenBtn?.addEventListener('click', openMobileFilters);
    mobileFilterCloseBtn?.addEventListener('click', closeMobileFilters);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && filterSidebar && !filterSidebar.classList.contains('hidden')) {
            closeMobileFilters();
        }
    });

    // Bed buttons selector synced to hidden input
    const bedButtons = document.querySelectorAll('.bed-btn');
    const bedsInput = document.getElementById('bedsInput');
    bedButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            bedButtons.forEach(function (b) {
                b.className = 'bed-btn h-9 rounded-lg bg-surface-container-low font-label-md text-label-md text-on-surface border border-outline-variant/40 hover:bg-surface-container transition-all';
            });
            btn.className = 'bed-btn h-9 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-bold shadow-sm';
            if (bedsInput) {
                bedsInput.value = btn.getAttribute('data-beds') || '';
            }
        });
    });

    // Select All / Clear All areas helper
    const toggleAllAreasBtn = document.getElementById('toggleAllAreasBtn');
    const areaCheckboxes = document.querySelectorAll('.area-checkbox');
    if (toggleAllAreasBtn && areaCheckboxes.length) {
        toggleAllAreasBtn.addEventListener('click', function () {
            const allChecked = Array.from(areaCheckboxes).every(cb => cb.checked);
            areaCheckboxes.forEach(cb => { cb.checked = !allChecked; });
            toggleAllAreasBtn.textContent = allChecked ? 'Select All' : 'Unselect All';
        });
    }

    // Dynamic Price Label Sync when sidebar Purpose radio changes
    const purposeRadios = document.querySelectorAll('input[name="intent"]');
    const priceLabel = document.getElementById('priceLabel');
    const priceSubtext = document.getElementById('priceSubtext');
    const minPriceInput = document.getElementById('minPriceInput');
    const maxPriceInput = document.getElementById('maxPriceInput');

    purposeRadios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            const isMonthly = radio.value === 'rent' || radio.value === 'roommates';
            if (priceLabel) priceLabel.textContent = isMonthly ? 'Monthly Rent (৳/মাস)' : 'Price Range (BDT)';
            if (priceSubtext) priceSubtext.textContent = isMonthly ? '৳১৫,০০০ - ৳১,৫০,০০০' : '৳৫০ লাখ - ৳৫ কোটি';
            if (minPriceInput) minPriceInput.placeholder = isMonthly ? '৳ 15,000' : '৳ 50 Lac';
            if (maxPriceInput) maxPriceInput.placeholder = isMonthly ? '৳ 1,50,000' : '৳ 5.00 Cr';
        });
    });
})();
</script>
@endpush
