@extends('layouts.app')

@section('title', $property->title.' | findmyproperties.xyz')
@section('meta_description', \Illuminate\Support\Str::limit($property->description ?: $property->title, 155))

@push('meta')
    <link rel="canonical" href="{{ route('listings.show', $property) }}">
    <meta property="og:title" content="{{ $property->title }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit($property->description ?: $property->title, 155) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('listings.show', $property) }}">
    <meta property="og:image" content="{{ \App\Modules\Marketplace\Support\PriceFormatter::primaryImageUrl($property) }}">
    <script type="application/ld+json">{!! json_encode($listingJsonLd, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
@php
    use App\Modules\Marketplace\Support\PriceFormatter;

    $isMonthly = PriceFormatter::isMonthlyIntent($property->intent);
    $priceEn = PriceFormatter::formatBdt($property->asking_price, $isMonthly);
    $priceBn = PriceFormatter::formatBdtBn($property->asking_price, $isMonthly);
    $org = $property->organization;
    $area = $property->area;
    $district = $area?->district;
    $division = $district?->division;
    $lat = $property->latitude ?? $property->location?->latitude ?? $area?->latitude;
    $lng = $property->longitude ?? $property->location?->longitude ?? $area?->longitude;
    $saveUrl = route('listings.save', $property);
    $loginUrl = \Illuminate\Support\Facades\Route::has('login') ? route('login') : route('listings.index');
    $sizeDisplay = $property->size_unit === 'sqft'
        ? number_format((float) $property->size_value).' Sq. Ft.'
        : rtrim(rtrim((string) $property->size_value, '0'), '.').' '.ucfirst($property->size_unit);
@endphp

<x-layout.header variant="explorer" :active-nav="$isMonthly ? 'rent' : 'buy'" :saved-count="$userSavedCount" />

<main class="w-full pt-20 bg-surface">
    <div x-data="{ reportModalOpen: false, shareCopied: false }" class="max-w-[1440px] mx-auto px-gutter-mobile md:px-margin py-space-lg">
        <!-- Breadcrumbs & Utility Actions -->
        <div class="flex flex-wrap items-center justify-between gap-space-sm mb-space-md">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 font-label-sm text-label-sm text-on-surface-variant">
                <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Home</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('listings.index') }}" class="hover:text-primary transition-colors">Properties</a>
                @if($division)
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <a href="{{ route('listings.index', ['division' => $division->slug]) }}" class="hover:text-primary transition-colors">{{ $division->name_en }}</a>
                @endif
                @if($area)
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <a href="{{ route('listings.index', ['area' => $area->slug]) }}" class="hover:text-primary transition-colors">{{ $area->name_en }}</a>
                @endif
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-on-surface font-semibold truncate max-w-[260px]">{{ $property->reference_code }}</span>
            </nav>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    data-save-property
                    data-save-url="{{ $saveUrl }}"
                    data-login-url="{{ $loginUrl }}"
                    data-auth="{{ auth()->check() ? '1' : '0' }}"
                    data-saved="{{ $isSaved ? '1' : '0' }}"
                    class="h-10 px-3.5 rounded-xl bg-surface-container-lowest hover:bg-surface-container border border-outline-variant/50 font-label-md text-label-md {{ $isSaved ? 'text-highlight-red' : 'text-on-surface' }} flex items-center gap-1.5 transition-all cursor-pointer shadow-sm">
                    <span class="material-symbols-outlined text-[19px]" @if($isSaved) style="font-variation-settings: 'FILL' 1;" @endif>favorite</span>
                    <span data-save-label>{{ $isSaved ? 'Saved' : 'Save' }}</span>
                </button>

                <button
                    type="button"
                    @click="navigator.clipboard?.writeText(window.location.href); shareCopied = true; setTimeout(() => shareCopied = false, 2200)"
                    class="h-10 px-3.5 rounded-xl bg-surface-container-lowest hover:bg-surface-container border border-outline-variant/50 font-label-md text-label-md text-on-surface flex items-center gap-1.5 transition-all cursor-pointer shadow-sm">
                    <span class="material-symbols-outlined text-[19px] text-primary">share</span>
                    <span x-text="shareCopied ? 'Link Copied!' : 'Share'">Share</span>
                </button>

                <button
                    type="button"
                    @click="reportModalOpen = true"
                    class="h-10 px-3.5 rounded-xl bg-surface-container-lowest hover:bg-error-container/40 border border-outline-variant/50 font-label-md text-label-md text-on-surface-variant hover:text-highlight-red flex items-center gap-1.5 transition-all cursor-pointer shadow-sm">
                    <span class="material-symbols-outlined text-[19px]">flag</span>
                    <span>Report</span>
                </button>
            </div>
        </div>

        @if(session('report_success'))
            <div class="mb-space-md p-3.5 rounded-xl bg-primary-fixed/40 border border-primary/20 text-on-primary-fixed font-label-md text-label-md flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[20px]">check_circle</span>
                <span>{{ session('report_success') }}</span>
            </div>
        @endif

        <!-- Main Two-Column Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">
            <!-- Left Primary Detail Column (8 cols) -->
            <div class="lg:col-span-8 space-y-space-lg">
                <!-- Gallery Component -->
                <div data-motion-hero>
                    <x-marketplace.property-gallery :property="$property" />
                </div>

                <!-- Headline, Price & Key Badges -->
                <section data-motion-hero class="bg-surface-container-lowest rounded-2xl p-space-lg border border-outline-variant/40 shadow-[0_4px_20px_-2px_rgba(25,28,30,0.04)]">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-space-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-[11px] font-bold uppercase">
                                {{ $property->category?->name_en ?? 'Property' }} • {{ strtoupper($property->intent) }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-[11px] font-semibold">
                                Ref: {{ $property->reference_code }}
                            </span>
                        </div>
                        <span class="font-label-sm text-label-sm text-outline">
                            {{ number_format($property->views_count) }} Views • {{ number_format($property->saves_count) }} Saves
                        </span>
                    </div>

                    <h1 class="font-headline-lg text-headline-lg text-on-surface font-bold tracking-tight leading-tight">
                        {{ $property->title }}
                    </h1>
                    @if($property->title_bn)
                        <p class="font-body-lg text-body-lg text-on-surface-variant mt-1">{{ $property->title_bn }}</p>
                    @endif

                    <p class="font-body-md text-body-md text-on-surface-variant mt-2 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px] text-primary">location_on</span>
                        <span>{{ $property->address ?: ($property->locality?->name_en.', '.$area?->name_en.', '.$district?->name_en) }}</span>
                    </p>

                    <div class="mt-space-md pt-space-md border-t border-surface-container flex flex-wrap items-baseline justify-between gap-space-md">
                        <div>
                            <div class="flex items-baseline gap-2.5">
                                <span class="font-numeral-lg text-[32px] text-primary font-bold tabular-nums">{{ $priceEn }}</span>
                                <span class="font-body-md text-body-md text-on-surface-variant">({{ $priceBn }})</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 mt-1 font-label-sm text-label-sm text-outline">
                                @if($property->price_per_sqft)
                                    <span>৳{{ number_format((float) $property->price_per_sqft) }} / sqft</span>
                                @endif
                                @if($property->negotiable)
                                    <span class="px-2 py-0.5 rounded bg-primary-fixed/40 text-on-primary-fixed font-semibold">Negotiable</span>
                                @endif
                                @if($property->service_charge)
                                    <span>Service Charge: ৳{{ number_format((float) $property->service_charge) }}/mo</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="#contact-seller" class="h-11 px-5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-md text-label-md font-bold flex items-center gap-1.5 shadow-sm transition-all">
                                <span class="material-symbols-outlined text-[18px]">call</span>
                                <span>Book Viewing</span>
                            </a>
                        </div>
                    </div>
                </section>

                <!-- Specifications Matrix -->
                <section data-motion-reveal class="bg-surface-container-lowest rounded-2xl p-space-lg border border-outline-variant/40 shadow-[0_4px_20px_-2px_rgba(25,28,30,0.04)]">
                    <h2 class="font-headline-md text-headline-md text-on-surface font-bold mb-space-md">Specifications &amp; Architectural Overview</h2>

                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-space-sm mb-space-lg">
                        <div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-primary-container text-[20px] mt-0.5 shrink-0">square_foot</span>
                            <div>
                                <span class="font-label-sm text-[11px] text-outline uppercase block">Size</span>
                                <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">{{ $sizeDisplay }}</span>
                            </div>
                        </div>
                        @if($property->bedrooms !== null)
                            <div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-primary-container text-[20px] mt-0.5 shrink-0">bed</span>
                                <div>
                                    <span class="font-label-sm text-[11px] text-outline uppercase block">Bedrooms</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">{{ $property->bedrooms }} Bedrooms</span>
                                </div>
                            </div>
                        @endif
                        @if($property->bathrooms !== null)
                            <div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-primary-container text-[20px] mt-0.5 shrink-0">bathtub</span>
                                <div>
                                    <span class="font-label-sm text-[11px] text-outline uppercase block">Bathrooms</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">{{ $property->bathrooms }} Bathrooms</span>
                                </div>
                            </div>
                        @endif
                        @if($property->balconies !== null)
                            <div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-primary-container text-[20px] mt-0.5 shrink-0">balcony</span>
                                <div>
                                    <span class="font-label-sm text-[11px] text-outline uppercase block">Balconies</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">{{ $property->balconies }} Balconies</span>
                                </div>
                            </div>
                        @endif
                        @if($property->floor_number !== null)
                            <div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-primary-container text-[20px] mt-0.5 shrink-0">layers</span>
                                <div>
                                    <span class="font-label-sm text-[11px] text-outline uppercase block">Floor Level</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">
                                        {{ $property->floor_number }}{{ $property->total_floors ? ' of '.$property->total_floors : '' }}
                                    </span>
                                </div>
                            </div>
                        @endif
                        @if($property->parking_spaces !== null)
                            <div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-primary-container text-[20px] mt-0.5 shrink-0">local_parking</span>
                                <div>
                                    <span class="font-label-sm text-[11px] text-outline uppercase block">Parking</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">{{ $property->parking_spaces }} Car Bay(s)</span>
                                </div>
                            </div>
                        @endif
                        @if($property->facing)
                            <div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-primary-container text-[20px] mt-0.5 shrink-0">explore</span>
                                <div>
                                    <span class="font-label-sm text-[11px] text-outline uppercase block">Facing</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold">{{ ucwords(str_replace('_', '-', $property->facing)) }}</span>
                                </div>
                            </div>
                        @endif
                        @if($property->construction_status)
                            <div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-primary-container text-[20px] mt-0.5 shrink-0">event_available</span>
                                <div>
                                    <span class="font-label-sm text-[11px] text-outline uppercase block">Handover Status</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold">{{ ucwords(str_replace('_', ' ', $property->construction_status)) }}</span>
                                </div>
                            </div>
                        @endif
                        @if($property->furnishing_status)
                            <div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-primary-container text-[20px] mt-0.5 shrink-0">chair</span>
                                <div>
                                    <span class="font-label-sm text-[11px] text-outline uppercase block">Furnishing</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold">{{ ucwords(str_replace('_', ' ', $property->furnishing_status)) }}</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="prose max-w-none text-on-surface-variant font-body-md text-body-md leading-relaxed">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mb-2">Property Description</h3>
                        <p>{{ $property->description }}</p>
                        @if($property->description_bn)
                            <p class="mt-2">{{ $property->description_bn }}</p>
                        @endif
                    </div>

                    <!-- Dynamic Amenities -->
                    @if($property->attributes->isNotEmpty())
                        <div class="mt-space-lg pt-space-md border-t border-surface-container">
                            <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold mb-space-sm">Verified Amenities &amp; Approvals</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($property->attributes as $attribute)
                                    <div class="flex items-center justify-between p-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                                        <span class="flex items-center gap-2 font-label-md text-label-md text-on-surface font-semibold">
                                            <span class="material-symbols-outlined text-[18px] text-primary-container">check_circle</span>
                                            <span>{{ ucwords(str_replace('_', ' ', $attribute->attribute_key)) }}</span>
                                        </span>
                                        <span class="font-body-sm text-body-sm text-on-surface-variant font-medium">{{ $attribute->attribute_value }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>

                <!-- PostGIS Location & Map Preview -->
                <section id="location-map" data-motion-reveal class="bg-surface-container-lowest rounded-2xl p-space-lg border border-outline-variant/40 shadow-[0_4px_20px_-2px_rgba(25,28,30,0.04)]">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-space-md">
                        <div>
                            <h2 class="font-headline-md text-headline-md text-on-surface font-bold">Location &amp; PostGIS Map Preview</h2>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                {{ $division?->name_en ?? 'Bangladesh' }} → {{ $district?->name_en ?? 'Dhaka' }} → {{ $property->area?->upazila?->name_en ?? '' }} → {{ $area?->name_en ?? '' }}{{ $property->locality ? ' → '.$property->locality->name_en : '' }}
                            </p>
                        </div>
                        @if($lat && $lng)
                            <span class="px-3 py-1 rounded-full bg-primary-fixed/40 text-on-primary-fixed font-label-sm text-label-sm font-bold tabular-nums shrink-0">
                                {{ number_format((float) $lat, 5) }}° N, {{ number_format((float) $lng, 5) }}° E
                            </span>
                        @endif
                    </div>

                    @if($lat && $lng)
                        <div class="rounded-xl overflow-hidden border border-outline-variant/40 bg-surface-container-low">
                            <iframe
                                title="Property Map Preview for {{ $property->title }}"
                                class="w-full h-72 border-0"
                                loading="lazy"
                                src="https://www.openstreetmap.org/export/embed.html?bbox={{ (float) $lng - 0.01 }},{{ (float) $lat - 0.008 }},{{ (float) $lng + 0.01 }},{{ (float) $lat + 0.008 }}&layer=mapnik&marker={{ (float) $lat }},{{ (float) $lng }}"></iframe>
                        </div>
                        <div class="mt-space-sm flex flex-wrap items-center justify-between gap-2">
                            <a href="{{ route('listings.index', ['lat' => $lat, 'lng' => $lng, 'radius_km' => 3]) }}"
                               class="inline-flex items-center gap-1.5 font-label-md text-label-md text-primary font-bold hover:underline">
                                <span class="material-symbols-outlined text-[18px]">radar</span>
                                <span>Search Properties Within 3 km Radius (PostGIS)</span>
                            </a>
                            <a href="https://maps.google.com/?q={{ $lat }},{{ $lng }}"
                               target="_blank"
                               rel="noopener"
                               class="inline-flex items-center gap-1 font-label-sm text-label-sm text-on-surface-variant hover:text-primary">
                                <span>Open in Google Maps</span>
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    @else
                        <div class="p-space-md rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface-variant">
                            Address: {{ $property->address ?: ($area?->name_en.', '.$district?->name_en) }}
                        </div>
                    @endif
                </section>

                <!-- Seller / Organization Profile Card -->
                @if($org)
                <section data-motion-reveal class="bg-surface-container-lowest rounded-2xl p-space-lg border border-outline-variant/40 shadow-[0_4px_20px_-2px_rgba(25,28,30,0.04)]">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
                        <div class="flex items-start gap-space-md">
                            <img src="{{ $org->logo_path ?: '/images/logo.jpg' }}" alt="{{ $org->name }}" class="w-14 h-14 rounded-2xl object-cover border border-surface-container shrink-0">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">{{ $org->name }}</h2>
                                    @if($org->verification_status === 'verified')
                                        <span class="px-2.5 py-0.5 rounded-full bg-primary-fixed/50 text-on-primary-fixed font-label-sm text-[11px] font-bold inline-flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">verified</span> Verified {{ ucfirst($org->type) }}
                                        </span>
                                    @endif
                                </div>
                                @if($org->description)
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">{{ $org->description }}</p>
                                @endif
                                <div class="flex flex-wrap items-center gap-space-md mt-2 font-label-sm text-label-sm text-outline">
                                    @if($org->rehab_membership_number)
                                        <span>REHAB: <strong class="text-on-surface">{{ $org->rehab_membership_number }}</strong></span>
                                    @endif
                                    @if($org->trade_license_number)
                                        <span>License: <strong class="text-on-surface">{{ $org->trade_license_number }}</strong></span>
                                    @endif
                                    @if($org->address)
                                        <span>{{ $org->address }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                @endif
            </div>

            <!-- Right Sticky Contact Seller + Native Ad Column (4 cols) -->
            <aside class="lg:col-span-4 space-y-space-lg lg:sticky lg:top-24">
                <x-marketplace.contact-seller-modal :property="$property" />

                <!-- Clearly Labelled Sponsored / Featured Native Ads -->
                @if($sidebarAds->isNotEmpty())
                    <div class="bg-surface-container-lowest rounded-2xl p-space-md border border-secondary-container/40 shadow-sm space-y-space-sm">
                        <div class="flex items-center justify-between pb-2 border-b border-surface-container">
                            <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-fixed font-label-sm text-[10px] font-bold uppercase">
                                SPONSORED • IN-HOUSE NATIVE ADS
                            </span>
                            <span class="font-label-sm text-[10px] text-outline">No Third-Party Trackers</span>
                        </div>
                        @foreach($sidebarAds as $ad)
                            @php
                                $adProperty = $ad->property;
                                $adUrl = $adProperty ? route('listings.show', $adProperty) : ($ad->destination_url ?: route('listings.index'));
                                $adImg = $adProperty ? PriceFormatter::primaryImageUrl($adProperty) : ($ad->image_path ?: asset('images/logo.jpg'));
                            @endphp
                            <a href="{{ $adUrl }}" class="block p-3 rounded-xl bg-gradient-to-r from-[#FFFDF8] to-surface-container-low hover:bg-surface-container transition-colors border border-secondary-fixed/60">
                                <div class="flex items-start gap-3">
                                    <img src="{{ $adImg }}" alt="{{ $ad->headline }}" class="w-16 h-16 rounded-lg object-cover shrink-0">
                                    <div class="min-w-0">
                                        <span class="inline-block px-2 py-0.5 rounded bg-secondary-fixed text-on-secondary-fixed font-label-sm text-[10px] font-bold uppercase mb-1">
                                            {{ $ad->badge_label }}
                                        </span>
                                        <h3 class="font-label-md text-label-md text-on-surface font-bold line-clamp-2">{{ $ad->headline }}</h3>
                                        @if($ad->subheadline)
                                            <p class="font-body-sm text-[12px] text-on-surface-variant line-clamp-1 mt-0.5">{{ $ad->subheadline }}</p>
                                        @endif
                                        <span class="inline-flex items-center gap-1 font-label-sm text-[11px] text-primary font-bold mt-1">
                                            <span>{{ $ad->cta_text }}</span>
                                            <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </aside>
        </div>

        <!-- Similar Properties Section -->
        @if($similarProperties->isNotEmpty())
            <section data-motion-reveal class="mt-space-xl pt-space-lg border-t border-surface-container-high">
                <div class="flex items-center justify-between mb-space-lg">
                    <div>
                        <span class="font-label-sm text-label-sm uppercase tracking-wider text-primary font-bold block">Recommended Alternatives</span>
                        <h2 class="font-headline-md text-headline-md text-on-surface font-bold">Similar Verified Properties</h2>
                    </div>
                    <a href="{{ route('listings.index', ['area' => $area?->slug]) }}" class="font-label-md text-label-md text-primary font-bold hover:underline flex items-center gap-1">
                        <span>View More</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-lg">
                    @foreach($similarProperties as $similar)
                        <x-marketplace.property-card
                            :property="$similar"
                            variant="home"
                            :is-saved="in_array($similar->id, $savedPropertyIds, true)" />
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Report Property Modal -->
        <div x-show="reportModalOpen"
             x-cloak
             @keydown.escape.window="reportModalOpen = false"
             class="fixed inset-0 z-50 bg-on-surface/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.outside="reportModalOpen = false" class="bg-surface-container-lowest rounded-2xl max-w-md w-full p-space-lg shadow-2xl border border-outline-variant/40">
                <div class="flex items-center justify-between pb-space-sm mb-space-md border-b border-surface-container">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Report Listing Issue</h2>
                    <button type="button" @click="reportModalOpen = false" aria-label="Close Report Modal" class="p-1.5 rounded-lg hover:bg-surface-container text-on-surface-variant cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>
                <form action="{{ route('listings.report', $property) }}" method="POST" class="space-y-space-sm">
                    @csrf
                    <div>
                        <label for="report-reason" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Reason <span class="text-highlight-red">*</span></label>
                        <select id="report-reason" name="reason" required class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/60 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                            <option value="fake_listing">Fake or Non-Existent Property</option>
                            <option value="incorrect_price">Incorrect / Misleading Price</option>
                            <option value="already_sold">Already Sold or Rented Out</option>
                            <option value="duplicate_listing">Duplicate Listing</option>
                            <option value="misleading_photos">Misleading Photos or Info</option>
                            <option value="spam_scam">Suspicious / Fraud Attempt</option>
                            <option value="other">Other Compliance Issue</option>
                        </select>
                    </div>
                    <div>
                        <label for="report-description" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Details (Optional)</label>
                        <textarea id="report-description" name="description" rows="3" placeholder="Describe what needs review by our verification desk..." class="w-full p-3 rounded-xl bg-surface-container-low border border-outline-variant/60 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="reportModalOpen = false" class="h-10 px-4 rounded-xl bg-surface-container hover:bg-surface-container-high font-label-md text-label-md text-on-surface cursor-pointer">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-xl bg-highlight-red hover:bg-[#c91820] text-on-error font-label-md text-label-md font-bold cursor-pointer">Submit Report</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<x-layout.footer variant="explorer" />
@endsection

@push('scripts')
<x-marketplace.save-script />
@endpush
