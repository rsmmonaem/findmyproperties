@extends('layouts.app')

@section('title', 'findmyproperties.xyz - Premier Real Estate Portal')
@section('meta_description', 'Bangladesh\'s most trusted verified real estate marketplace & direct owner portal across Dhaka, Chattogram, and Sylhet.')

@push('meta')
    <link rel="canonical" href="{{ route('home') }}">
    @php
        $homeJsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'FindMyProperties.xyz',
            'url' => route('home'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('listings.index').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($homeJsonLd, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
@php
    use App\Modules\Marketplace\Support\PriceFormatter;
    $heroProperty = $heroCreative?->property ?? $featuredProperties->first();
    $heroImg = $heroProperty ? PriceFormatter::primaryImageUrl($heroProperty) : asset('images/logo.jpg');
    $heroOrgName = $heroCreative?->campaign?->organization?->name ?? $heroProperty?->organization?->name ?? 'Shanta & Rangs Waterfront JV';
    $heroLocality = $heroProperty?->locality?->name_en ?? $heroProperty?->area?->name_en ?? 'Gulshan North Avenue';
    $heroWaPhone = preg_replace('/[^0-9]/', '', (string) ($heroProperty?->organization?->phone ?? '8801700000000'));
@endphp

<x-layout.header variant="explorer" active-nav="buy" :saved-count="$userSavedCount" />

<main class="w-full pt-20 bg-surface">
    <div class="flex flex-col w-full">
        <!-- Top Ambient Glow Layer -->
        <div class="relative w-full overflow-hidden">
            <div class="absolute -top-40 right-1/4 w-[620px] h-[620px] rounded-full bg-gradient-to-br from-primary-fixed/25 to-secondary-fixed/20 blur-3xl pointer-events-none"></div>
            <div class="absolute top-1/2 -left-32 w-[480px] h-[480px] rounded-full bg-surface-container-high/60 blur-3xl pointer-events-none"></div>

            <!-- 1. Hero Section: Asymmetrical Split-Screen (60% Left Content, 40% Right Vertical Command Search Hub) -->
            <section class="relative w-full max-w-[1440px] mx-auto px-gutter pt-8 pb-16 lg:pb-20">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg lg:gap-space-xl items-start">
                    <!-- Left Hero Column (60% width = col-span-7) -->
                    <div class="lg:col-span-7 flex flex-col justify-between h-full pt-2">
                        <div>
                            <div class="inline-flex items-center gap-2 bg-surface-container-lowest shadow-sm px-space-md py-1.5 rounded-full mb-space-md">
                                <span class="w-2.5 h-2.5 rounded-full bg-primary-container animate-pulse"></span>
                                <span class="font-label-sm text-label-sm uppercase tracking-widest text-primary font-bold">100% Verified Dhaka &amp; BD Real Estate</span>
                                <span class="text-outline text-xs">•</span>
                                <span class="font-label-sm text-label-sm text-highlight-red font-semibold">Zero Third-Party Ad Network</span>
                            </div>
                            <h1 data-motion-hero class="font-headline-xl text-[30px] leading-[1.3] sm:text-[38px] lg:text-[44px] lg:leading-[1.22] font-bold text-on-surface tracking-tight">
                                বাংলাদেশের সবচেয়ে বিশ্বস্ত <span class="text-primary font-bold underline decoration-secondary-container/80 decoration-4 underline-offset-8">প্রপার্টি মার্কেটপ্লেস</span> ও ডাইরেক্ট ওনার পোর্টাল
                            </h1>
                            <p data-motion-hero class="font-body-lg text-body-lg text-on-surface-variant mt-space-md max-w-2xl leading-relaxed">
                                ভেরিফায়েড ফ্ল্যাট, প্লট ও কমার্শিয়াল স্পেস কিনুন, ভাড়া নিন অথবা সরাসরি বিক্রি করুন কোনো থার্ড-পার্টি গুগল অ্যাডস বা অপ্রয়োজনীয় ব্রোকার ঝামেলা ছাড়াই।
                            </p>
                        </div>

                        <!-- Real-time Verification Ticker (Dynamic from PostgreSQL + Redis) -->
                        <div class="mt-space-lg lg:mt-space-xl">
                            <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-space-md border-l-4 border-primary-container">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-bold">Live Inventory Verified</span>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-primary-fixed text-on-primary-fixed uppercase tracking-wider">Audit Pass</span>
                                    </div>
                                    <div class="flex items-baseline gap-2">
                                        <span class="font-numeral-lg text-numeral-lg text-primary tabular-nums">{{ number_format($verifiedCount) }}</span>
                                        <span class="font-body-sm text-body-sm text-on-surface-variant">Active Verified Titles ({{ number_format($totalPublishedCount) }} Live)</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 font-label-sm text-label-sm text-primary bg-surface-container-low px-space-md py-2 rounded-lg">
                                    <span class="material-symbols-outlined text-[18px] text-primary-container">verified</span>
                                    <span>{{ $verifiedRatio }}% Verified Title &amp; Deed Checked</span>
                                </div>
                            </div>

                            <!-- Quick Spec Tags below Left Column -->
                            <div class="flex flex-wrap items-center gap-space-sm pt-space-md text-on-surface-variant font-label-sm text-label-sm">
                                <span class="text-outline uppercase tracking-wider font-semibold">Trending Searches:</span>
                                <a class="px-2.5 py-1 rounded-full bg-surface-container hover:bg-surface-container-high transition-colors" href="{{ route('listings.index', ['area' => 'dhanmondi']) }}">Dhanmondi Lakefront</a>
                                <a class="px-2.5 py-1 rounded-full bg-surface-container hover:bg-surface-container-high transition-colors" href="{{ route('listings.index', ['area' => 'gulshan']) }}">Gulshan Luxury Suites</a>
                                <a class="px-2.5 py-1 rounded-full bg-surface-container hover:bg-surface-container-high transition-colors" href="{{ route('listings.index', ['area' => 'bashundhara-ra']) }}">Bashundhara R/A Ready</a>
                                <a class="px-2.5 py-1 rounded-full bg-surface-container hover:bg-surface-container-high transition-colors" href="{{ route('listings.index', ['intent' => 'commercial']) }}">Commercial Floor Gulshan</a>
                            </div>
                        </div>
                    </div>

                    <!-- Right Hero Column (40% width = col-span-5): Vertical Command Search Box -->
                    <div class="lg:col-span-5 w-full" data-motion-hero>
                        <x-marketplace.search-console :areas="$areas" :categories="$categories" :verified-count="$verifiedCount" />
                    </div>
                </div>
            </section>
        </div>

        <!-- 2. Full-Width Panoramic Native Ad Sponsor Card (Horizontal Split Layout) -->
        @if($heroProperty)
        <section id="native-boost" data-motion-reveal class="w-full max-w-[1440px] mx-auto px-gutter mb-space-xl">
            <div class="relative bg-gradient-to-r from-[#FFFBF5] via-[#FFFDF9] to-surface rounded-2xl shadow-xl overflow-hidden p-space-md lg:p-space-lg border border-secondary-fixed">
                <!-- Top Sub-Bar -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-space-sm pb-space-sm mb-space-md border-b border-surface-container">
                    <div class="flex flex-wrap items-center gap-space-sm">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-container text-on-secondary-fixed font-label-sm text-label-sm tracking-wide font-bold">
                            <span class="material-symbols-outlined text-[16px]">hotel_class</span>
                            <span>NATIVE AD • {{ strtoupper($heroCreative?->badge_label ?? 'FEATURED') }} PARTNER DEVELOPER</span>
                        </div>
                        <span class="font-label-sm text-label-sm text-outline">Exclusive In-House Presentation • No Ad Network Tracking</span>
                    </div>
                    <div class="flex items-center gap-space-xs font-label-sm text-label-sm text-on-surface-variant">
                        <span class="w-2 h-2 rounded-full bg-primary-container"></span>
                        <span>Only 3 Developer Slots / Quarter Available</span>
                    </div>
                </div>

                <!-- Panoramic Split Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-stretch">
                    <!-- Left Panoramic Visual Column -->
                    <a href="{{ route('listings.show', $heroProperty) }}" class="lg:col-span-6 relative group overflow-hidden rounded-xl min-h-[300px] lg:min-h-[360px] flex flex-col justify-end">
                        <div class="absolute inset-0 w-full h-full bg-cover bg-center rounded-xl transform group-hover:scale-105 transition-all duration-700"
                             style="background-image: url('{{ $heroImg }}')"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-on-surface/90 via-on-surface/30 to-transparent rounded-xl pointer-events-none"></div>
                        <div class="relative z-10 p-space-lg text-surface-container-lowest">
                            <div class="inline-flex items-center gap-2 mb-2">
                                <span class="px-2.5 py-0.5 rounded bg-primary-container text-on-primary font-label-sm text-label-sm uppercase tracking-wider font-bold">{{ $heroOrgName }}</span>
                                <span class="px-2.5 py-0.5 rounded bg-surface-container-lowest/20 backdrop-blur-md font-label-sm text-label-sm">{{ $heroLocality }}</span>
                            </div>
                            <h2 class="font-headline-lg text-headline-lg font-bold tracking-tight text-surface-container-lowest">
                                {{ $heroCreative?->headline ?? $heroProperty->title }}
                            </h2>
                            <p class="font-body-sm text-body-sm text-surface-container-highest/90 max-w-xl mt-1">
                                {{ $heroCreative?->subheadline ?? $heroProperty->description }}
                            </p>
                        </div>
                    </a>

                    <!-- Right Content, Specs & Direct Developer CTAs Column -->
                    <div class="lg:col-span-6 flex flex-col justify-between h-full space-y-space-md">
                        <div>
                            <div class="flex items-baseline justify-between mb-space-xs">
                                <span class="font-label-sm text-label-sm text-outline uppercase tracking-wider font-bold">Launch Price &amp; Structure</span>
                                <span class="font-label-sm text-label-sm text-on-secondary-fixed font-bold bg-secondary-fixed px-2 py-0.5 rounded">
                                    {{ $heroProperty->is_rajuk_approved ? 'RAJUK Approved' : 'Verified Title' }}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-2 mb-space-sm">
                                <span class="font-numeral-lg text-numeral-lg text-primary tabular-nums">
                                    {{ PriceFormatter::formatBdt($heroProperty->asking_price, PriceFormatter::isMonthlyIntent($heroProperty->intent)) }}
                                </span>
                                @if($heroProperty->price_per_sqft)
                                    <span class="font-body-sm text-body-sm text-outline">৳{{ number_format((float) $heroProperty->price_per_sqft) }} / sqft</span>
                                @endif
                                <span class="font-label-sm text-label-sm text-primary-container font-semibold">Direct via findmyproperties.xyz</span>
                            </div>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                {{ $heroProperty->description }}
                            </p>
                        </div>

                        <!-- 4 Architectural Specs in 2x2 Grid -->
                        <div class="grid grid-cols-2 gap-space-xs">
                            <div class="bg-surface-container-lowest p-space-sm rounded-lg flex items-center gap-2 shadow-sm">
                                <span class="material-symbols-outlined text-primary-container text-[20px]">roofing</span>
                                <div>
                                    <span class="font-label-sm text-label-sm text-outline block leading-none">Floor Size</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">{{ number_format((float) $heroProperty->size_value) }} {{ strtoupper($heroProperty->size_unit) }}</span>
                                </div>
                            </div>
                            <div class="bg-surface-container-lowest p-space-sm rounded-lg flex items-center gap-2 shadow-sm">
                                <span class="material-symbols-outlined text-primary-container text-[20px]">bedroom_parent</span>
                                <div>
                                    <span class="font-label-sm text-label-sm text-outline block leading-none">Configuration</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold">
                                        {{ $heroProperty->bedrooms ? $heroProperty->bedrooms.' Suites + '.($heroProperty->bathrooms ?? 0).' Baths' : ($heroProperty->category?->name_en ?? 'Flagship Unit') }}
                                    </span>
                                </div>
                            </div>
                            <div class="bg-surface-container-lowest p-space-sm rounded-lg flex items-center gap-2 shadow-sm">
                                <span class="material-symbols-outlined text-primary-container text-[20px]">security</span>
                                <div>
                                    <span class="font-label-sm text-label-sm text-outline block leading-none">Legal Title</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold">{{ $heroProperty->is_rajuk_approved ? 'RAJUK & Freehold' : 'Verified Registry' }}</span>
                                </div>
                            </div>
                            <div class="bg-surface-container-lowest p-space-sm rounded-lg flex items-center gap-2 shadow-sm">
                                <span class="material-symbols-outlined text-primary-container text-[20px]">electric_bolt</span>
                                <div>
                                    <span class="font-label-sm text-label-sm text-outline block leading-none">Parking &amp; Facing</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold">{{ $heroProperty->parking_spaces ?? 0 }} Bays • {{ ucfirst(str_replace('_', ' ', (string) ($heroProperty->facing ?? 'South'))) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- CTAs Aligned Horizontally -->
                        <div class="flex flex-col sm:flex-row items-center gap-space-xs pt-space-xs">
                            <a href="{{ route('listings.show', $heroProperty) }}#contact-seller"
                               class="w-full sm:w-auto flex-1 h-11 bg-primary-container text-on-primary hover:bg-primary font-label-md text-label-md rounded-xl transition-all shadow-md flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                                <span>{{ $heroCreative?->cta_text ?? 'Book VIP Site Visit' }}</span>
                            </a>
                            @if($heroWaPhone)
                                <a class="w-full sm:w-auto h-11 px-4 bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-md text-label-md rounded-xl transition-all shadow-sm flex items-center justify-center gap-2"
                                   href="https://wa.me/{{ $heroWaPhone }}?text={{ urlencode('Interested in '.$heroProperty->title) }}" rel="noopener" target="_blank">
                                    <span class="material-symbols-outlined text-[18px] text-primary-container">chat</span>
                                    <span>WhatsApp Brochure</span>
                                </a>
                            @endif
                            <a aria-label="View Property Specs" href="{{ route('listings.show', $heroProperty) }}"
                               class="w-full sm:w-auto h-11 px-4 bg-surface-container-lowest hover:bg-surface-container text-outline hover:text-on-surface font-label-md text-label-md rounded-xl transition-all shadow-sm flex items-center justify-center">
                                <span class="material-symbols-outlined text-[20px]">floor</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @endif

        <!-- 3. Dynamic Marketplace Feed: Distinct 3-Column Grid Layout -->
        <section x-data="{ feedFilter: 'all' }" class="w-full max-w-[1440px] mx-auto px-gutter mb-space-xl">
            <!-- Section Header & Filter Pills -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="font-label-sm text-label-sm uppercase tracking-wider text-primary font-bold">Curated Real Estate Feed</span>
                        <span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-fixed text-[11px] font-bold">Real-time Updated</span>
                    </div>
                    <h2 class="font-headline-lg text-headline-lg text-on-surface tracking-tight font-bold">
                        আজকের এক্সক্লুসিভ প্রপার্টি কালেকশন
                    </h2>
                </div>
                <!-- Quick Filter Pills -->
                <div class="flex items-center gap-space-xs overflow-x-auto pb-1 max-w-full no-scrollbar">
                    <button @click="feedFilter = 'all'"
                            :class="feedFilter === 'all' ? 'bg-primary-container text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                            class="px-space-md py-1.5 rounded-full font-label-md text-label-md shrink-0 transition-colors cursor-pointer" type="button">All (সবগুলো)</button>
                    <button @click="feedFilter = 'direct'"
                            :class="feedFilter === 'direct' ? 'bg-primary-container text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                            class="px-space-md py-1.5 rounded-full font-label-md text-label-md shrink-0 transition-colors cursor-pointer" type="button">Direct Owner (নো ব্রোকার)</button>
                    <button @click="feedFilter = 'apartment'"
                            :class="feedFilter === 'apartment' ? 'bg-primary-container text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                            class="px-space-md py-1.5 rounded-full font-label-md text-label-md shrink-0 transition-colors cursor-pointer" type="button">Premium Apartments</button>
                    <button @click="feedFilter = 'commercial'"
                            :class="feedFilter === 'commercial' ? 'bg-primary-container text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                            class="px-space-md py-1.5 rounded-full font-label-md text-label-md shrink-0 transition-colors cursor-pointer" type="button">Office Spaces</button>
                    <button @click="feedFilter = 'ready'"
                            :class="feedFilter === 'ready' ? 'bg-primary-container text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant hover:text-on-surface'"
                            class="px-space-md py-1.5 rounded-full font-label-md text-label-md shrink-0 transition-colors cursor-pointer" type="button">Ready to Move</button>
                </div>
            </div>

            <!-- 3-Column Grid Rhythm: Verified Direct Listings + Native Boost Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-lg">
                @foreach($featuredProperties->take(5) as $property)
                    @php
                        $matchesDirect = $property->is_direct_owner;
                        $matchesApartment = in_array($property->category?->slug, ['apartment-flat', 'penthouse', 'duplex'], true);
                        $matchesCommercial = $property->category?->group_type === 'commercial';
                        $matchesReady = $property->construction_status === 'ready';
                    @endphp
                    <div x-show="feedFilter === 'all'
                            || (feedFilter === 'direct' && {{ $matchesDirect ? 'true' : 'false' }})
                            || (feedFilter === 'apartment' && {{ $matchesApartment ? 'true' : 'false' }})
                            || (feedFilter === 'commercial' && {{ $matchesCommercial ? 'true' : 'false' }})
                            || (feedFilter === 'ready' && {{ $matchesReady ? 'true' : 'false' }})"
                         class="contents">
                        <x-marketplace.property-card
                            :property="$property"
                            variant="home"
                            :is-saved="in_array($property->id, $savedPropertyIds, true)" />
                    </div>
                @endforeach

                <!-- CARD 6 (NATIVE AD - Buyer Wanted Spot): Reverse Inquiry Ad from PostgreSQL -->
                @if($spotlightRequirement)
                    <div data-motion-reveal class="bg-gradient-to-br from-secondary-fixed/50 via-surface-container-lowest to-surface-container-lowest rounded-2xl shadow-md hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between p-space-lg relative overflow-hidden group border-2 border-dashed border-outline-variant">
                        <div class="flex flex-col gap-space-sm">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-highlight-red text-on-primary font-label-sm text-label-sm font-bold">
                                    <span class="material-symbols-outlined text-[16px]">person_search</span>
                                    <span>VERIFIED BUYER INQUIRY AD</span>
                                </span>
                                <span class="font-label-sm text-label-sm text-highlight-red font-semibold">
                                    {{ strtoupper($spotlightRequirement->urgency) }}
                                </span>
                            </div>
                            <div class="mt-2">
                                <div class="inline-block px-2 py-0.5 rounded bg-surface-container text-on-surface font-label-sm text-label-sm font-bold uppercase mb-2">
                                    Target Zone: {{ $spotlightRequirement->area?->name_en ?? 'Dhaka Prime' }}
                                </div>
                                <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">
                                    {{ $spotlightRequirement->title }}
                                </h3>
                                <p class="font-body-md text-body-md text-on-surface-variant mt-2 leading-relaxed line-clamp-3">
                                    {{ $spotlightRequirement->description }}
                                </p>
                            </div>
                            <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm my-2">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="font-label-sm text-label-sm text-outline block">Pre-Funded Buyer Budget</span>
                                        <span class="font-headline-sm text-headline-sm text-primary font-bold tabular-nums">
                                            {{ PriceFormatter::formatBdt($spotlightRequirement->budget_max, $spotlightRequirement->intent === 'rent') }}
                                            {{ ucfirst($spotlightRequirement->payment_method) }}
                                        </span>
                                    </div>
                                    <div class="w-10 h-10 rounded-full bg-primary-fixed flex items-center justify-center text-on-primary-fixed">
                                        <span class="material-symbols-outlined text-[20px]">account_balance</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="pt-space-md border-t border-surface-container">
                            <a href="{{ route('requirements.index') }}" class="w-full h-11 bg-primary-container text-on-primary hover:bg-primary font-label-md text-label-md rounded-xl transition-all shadow-md flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-[18px]">mark_chat_unread</span>
                                <span>View &amp; Respond to Buyer Demands</span>
                            </a>
                            <span class="font-label-sm text-label-sm text-outline text-center block mt-2">Zero commission for direct owners.</span>
                        </div>
                    </div>
                @elseif($featuredProperties->count() >= 6)
                    <x-marketplace.property-card
                        :property="$featuredProperties->get(5)"
                        variant="home"
                        :is-saved="in_array($featuredProperties->get(5)->id, $savedPropertyIds, true)" />
                @endif
            </div>

            <div class="mt-space-lg flex justify-center">
                <a href="{{ route('listings.index') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-md text-label-md font-bold border border-outline-variant/50 shadow-sm transition-all">
                    <span>Explore All {{ number_format($totalPublishedCount) }} Verified Listings</span>
                    <span class="material-symbols-outlined text-[18px] text-primary">arrow_forward</span>
                </a>
            </div>
        </section>

        <!-- 4. Architectural Engine: Dual-Column (2x2 Balanced Grid) -->
        <section data-motion-reveal class="w-full bg-surface-container-low py-space-xl my-space-xl">
            <div class="max-w-[1440px] mx-auto px-gutter">
                <div class="text-center max-w-3xl mx-auto mb-space-xl">
                    <span class="font-label-sm text-label-sm uppercase tracking-widest text-primary font-bold block mb-1">
                        Architectural Portal Engine
                    </span>
                    <h2 class="font-headline-lg text-headline-lg text-on-surface font-bold tracking-tight">
                        কেন findmyproperties.xyz সাধারণ ক্লাসিফাইড সাইটগুলোর চেয়ে অনন্য?
                    </h2>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-space-xs">
                        একটি সেন্ট্রাল ইনফ্রাস্ট্রাকচার যা প্রপার্টি লেনদেনের প্রতিটি ধাপে নিশ্চিত করে গতি, ডেটা সিকিউরিটি এবং বিজ্ঞাপনহীন খাঁটি অভিজ্ঞতা।
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-space-lg">
                    <div class="bg-surface-container-lowest p-space-lg rounded-2xl shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between">
                        <div class="flex items-start gap-space-md">
                            <div class="w-14 h-14 rounded-2xl bg-primary-fixed flex items-center justify-center text-on-primary-fixed shrink-0">
                                <span class="material-symbols-outlined text-[30px]">switch_account</span>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mb-2">Dynamic Role Switching</h3>
                                <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                                    এক ক্লিকে বায়ার থেকে সেলার বা প্রফেশনাল ব্রোকার মোডে সুইচ করুন। হিস্ট্রি, বুকিং বা সেভ করা প্রপার্টির কোনো ডেটা পরিবর্তন ছাড়াই সম্পূর্ণ ওয়ার্কস্পেস আপডেট হয়।
                                </p>
                            </div>
                        </div>
                        <div class="mt-space-md pt-space-sm border-t border-surface-container flex items-center justify-between font-label-sm text-label-sm text-primary font-semibold">
                            <span>Seamless Multi-Identity</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </div>
                    </div>

                    <div class="bg-surface-container-lowest p-space-lg rounded-2xl shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between">
                        <div class="flex items-start gap-space-md">
                            <div class="w-14 h-14 rounded-2xl bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed shrink-0">
                                <span class="material-symbols-outlined text-[30px]">block</span>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mb-2">100% In-House Native Ads</h3>
                                <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                                    কোনো তৃতীয় পক্ষের গুগল ব্যানার বা বিরক্তিকর পপ-আপ নেই। শুধুমাত্র প্রকৃত প্রপার্টি স্পনসরশিপ ও ডেভেলপারদের প্রজেক্ট ফিডে মসৃণভাবে উপস্থাপিত হয়।
                                </p>
                            </div>
                        </div>
                        <div class="mt-space-md pt-space-sm border-t border-surface-container flex items-center justify-between font-label-sm text-label-sm text-highlight-red font-semibold">
                            <span>Zero Third-Party Trackers</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </div>
                    </div>

                    <div class="bg-surface-container-lowest p-space-lg rounded-2xl shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between">
                        <div class="flex items-start gap-space-md">
                            <div class="w-14 h-14 rounded-2xl bg-secondary-container flex items-center justify-center text-on-secondary-fixed shrink-0">
                                <span class="material-symbols-outlined text-[30px]">insights</span>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mb-2">AI + GTM Auto-Tracking</h3>
                                <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                                    লিস্টিংয়ের প্রতিটি ভিজিটর কোন জোন ও সোশ্যাল চ্যানেল থেকে আসল—রিয়েল-টাইম অডিয়েন্স ইন্টেলিজেন্স ড্যাশবোর্ডে দেখে ক্যাম্পেইন বাজেট অপ্টিমাইজ করুন।
                                </p>
                            </div>
                        </div>
                        <div class="mt-space-md pt-space-sm border-t border-surface-container flex items-center justify-between font-label-sm text-label-sm text-secondary font-semibold">
                            <span>Instant Analytics CRM</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </div>
                    </div>

                    <div class="bg-surface-container-lowest p-space-lg rounded-2xl shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between">
                        <div class="flex items-start gap-space-md">
                            <div class="w-14 h-14 rounded-2xl bg-primary-fixed-dim flex items-center justify-center text-on-primary-fixed shrink-0">
                                <span class="material-symbols-outlined text-[30px]">forum</span>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mb-2">Direct Owner Connect</h3>
                                <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                                    সরাসরি মালিকের সাথে হোয়াটসঅ্যাপ বা ফোন কলে যুক্ত হোন। হিডেন কোনো ব্রোকার চার্জ বা মধ্যস্বত্বভোগী ছাড়াই স্বচ্ছ ও আইনসম্মত চুক্তি সম্পাদন করুন।
                                </p>
                            </div>
                        </div>
                        <div class="mt-space-md pt-space-sm border-t border-surface-container flex items-center justify-between font-label-sm text-label-sm text-primary font-semibold">
                            <span>Transparent Agreements</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. Horizontal Split Appraisal Banner: Side-by-Side Content & Form -->
        <section data-motion-reveal class="w-full max-w-[1440px] mx-auto px-gutter mb-space-xl">
            <div class="relative bg-primary text-on-primary rounded-3xl p-space-lg lg:p-space-xl shadow-2xl overflow-hidden">
                <div class="absolute -right-20 -bottom-20 w-96 h-96 rounded-full bg-primary-container/40 blur-2xl pointer-events-none"></div>
                <div class="absolute -left-12 -top-12 w-64 h-64 rounded-full bg-primary-fixed-dim/10 blur-xl pointer-events-none"></div>
                <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-center">
                    <div class="lg:col-span-6 flex flex-col justify-between">
                        <div>
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-secondary-container text-on-secondary-fixed font-label-sm text-label-sm mb-space-md font-bold uppercase tracking-wider">
                                <span class="material-symbols-outlined text-[16px]">rocket_launch</span>
                                <span>Boost Engine {{ date('Y') }}</span>
                            </div>
                            <h2 class="font-headline-xl text-headline-xl text-on-primary font-bold tracking-tight leading-tight mb-space-sm">
                                আপনার প্রপার্টি দ্রুত বিক্রি বা ভাড়া দিতে চান?
                            </h2>
                            <p class="font-body-lg text-body-lg text-primary-fixed max-w-xl leading-relaxed">
                                বুস্ট করুন আমাদের নেটিভ স্পনসরড নেটওয়ার্কে! প্রতিদিন হাজার হাজার যাচাইকৃত ক্রেতা ও প্রবাসী বিনিয়োগকারীদের কাছে পৌঁছান সবার আগে।
                            </p>
                        </div>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-space-md mt-space-lg text-primary-fixed font-label-md text-label-md">
                            <div class="inline-flex items-center gap-2 bg-on-primary/10 px-3 py-2 rounded-xl backdrop-blur-sm">
                                <span class="material-symbols-outlined text-[20px] text-primary-fixed">check_circle</span>
                                <span>গড় বিক্রয় সময়: মাত্র ১৮ দিন</span>
                            </div>
                            <div class="inline-flex items-center gap-2 bg-on-primary/10 px-3 py-2 rounded-xl backdrop-blur-sm">
                                <span class="material-symbols-outlined text-[20px] text-primary-fixed">check_circle</span>
                                <span>ফ্রি ভ্যালুয়েশন কনসালটেশন</span>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-6">
                        <div class="bg-surface-container-lowest text-on-surface p-space-lg rounded-2xl shadow-xl border border-surface-container">
                            <div class="mb-space-md">
                                <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-bold block mb-1">Instant Appraisal &amp; Boost</span>
                                <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">ফ্রি লিস্টিং ও ভ্যালুয়েশন রিকুয়েস্ট</h3>
                            </div>
                            <form action="{{ route('marketplace.appraisal') }}" method="POST" class="space-y-space-sm" id="boost-lead-form">
                                @csrf
                                <div>
                                    <label for="appraisal-phone" class="font-label-sm text-label-sm text-outline font-semibold block mb-1">ফোন নম্বর (WhatsApp Preferred)</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-3 text-outline font-body-md text-body-md">+880</span>
                                        <input id="appraisal-phone" name="phone" class="w-full h-11 pl-16 pr-3 bg-surface-container-low text-on-surface rounded-xl font-body-md text-body-md focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none transition-all" placeholder="1712 345 678" required type="tel">
                                    </div>
                                </div>
                                <div>
                                    <label for="appraisal-summary" class="font-label-sm text-label-sm text-outline font-semibold block mb-1">প্রপার্টির এলাকা ও ধরণ</label>
                                    <input id="appraisal-summary" name="property_summary" class="w-full h-11 px-3 bg-surface-container-low text-on-surface rounded-xl font-body-md text-body-md focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none transition-all" placeholder="উদা: Gulshan-2, 3 BHK Apartment" required type="text">
                                </div>
                                <div class="pt-2">
                                    <button class="w-full h-12 bg-primary-container text-on-primary hover:bg-primary font-label-md text-label-md rounded-xl transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer" id="submit-btn" type="submit">
                                        <span class="material-symbols-outlined text-[20px]">trending_up</span>
                                        <span>গেট ফ্রি ভ্যালুয়েশন &amp; বুস্ট শুরু করুন</span>
                                    </button>
                                </div>
                                @if(session('appraisal_success'))
                                    <div class="p-3 rounded-lg bg-primary-fixed/30 text-primary text-center font-label-md text-label-md">
                                        {{ session('appraisal_success') }}
                                    </div>
                                @endif
                                <div class="hidden p-3 rounded-lg bg-primary-fixed/30 text-primary text-center font-label-md text-label-md" id="lead-success-msg">
                                    ধন্যবাদ! আমাদের সিনিয়র কনসালট্যান্ট ৩০ মিনিটের মধ্যে কল করবেন।
                                </div>
                            </form>
                        </div>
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
    const boostForm = document.getElementById('boost-lead-form');
    if (!boostForm) return;

    boostForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        const btn = document.getElementById('submit-btn');
        const msg = document.getElementById('lead-success-msg');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const phoneInput = document.getElementById('appraisal-phone');
        const summaryInput = document.getElementById('appraisal-summary');

        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span> <span>প্রসেসিং হচ্ছে...</span>';

        try {
            const response = await fetch(boostForm.getAttribute('action'), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    phone: phoneInput.value,
                    property_summary: summaryInput.value,
                }),
            });

            if (response.ok) {
                btn.classList.add('hidden');
                msg.classList.remove('hidden');
                boostForm.reset();
                return;
            }
        } catch (e) {
            // Fall back to standard submission on network anomaly
        }

        btn.disabled = false;
        boostForm.submit();
    });
})();
</script>
@endpush
