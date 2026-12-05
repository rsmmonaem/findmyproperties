@props([
    'property',
    'variant' => 'explorer',
    'isSaved' => false,
    'filterTag' => 'all',
])

@php
    use App\Modules\Marketplace\Support\PriceFormatter;

    $isMonthly = PriceFormatter::isMonthlyIntent($property->intent);
    $imageUrl = PriceFormatter::primaryImageUrl($property);
    $detailUrl = route('listings.show', $property);
    $saveUrl = route('listings.save', $property);
    $loginUrl = \Illuminate\Support\Facades\Route::has('login') ? route('login') : route('listings.index');

    $priceEn = PriceFormatter::formatBdt($property->asking_price, $isMonthly);
    $priceBn = PriceFormatter::formatBdtBn($property->asking_price, $isMonthly);
    $ppsEn = $property->price_per_sqft ? '৳'.number_format((float) $property->price_per_sqft).' / sqft' : ($property->negotiable ? 'Negotiable' : 'Verified Rate');
    $ppsBn = $property->price_per_sqft ? '(৳'.PriceFormatter::toBengaliDigits(number_format((float) $property->price_per_sqft)).'/sqft)' : ($property->negotiable ? '(নেগোসিয়েবল)' : '');

    $localityText = $property->locality?->name_en ?: ($property->area?->name_en ?? 'Dhaka');
    $localityBn = $property->locality?->name_bn ?: ($property->area?->name_bn ?? 'ঢাকা');
    $orgName = $property->organization?->name ?? 'Verified Seller';
    $isSponsored = (bool) $property->is_sponsored;
    $isVerified = $property->verification_status === 'verified';
    $isDirectOwner = (bool) $property->is_direct_owner;

    $sizeDisplay = $property->size_unit === 'sqft'
        ? number_format((float) $property->size_value).' sqft'
        : rtrim(rtrim((string) $property->size_value, '0'), '.').' '.$property->size_unit;

    $dataType = match ($property->intent) {
        'rent', 'lease' => 'rent',
        'roommate' => 'roommates',
        default => $property->category?->group_type === 'commercial' ? 'commercial' : 'buy',
    };
@endphp

@if($variant === 'home')
<div data-motion-reveal
     data-filter-group="{{ $filterTag }}"
     class="{{ $isSponsored ? 'bg-gradient-to-b from-[#FFFDF8] to-surface-container-lowest border-t-2 border-secondary-container' : 'bg-surface-container-lowest' }} rounded-2xl shadow-md hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col overflow-hidden relative group">
    <div class="relative w-full h-60 overflow-hidden">
        <a href="{{ $detailUrl }}" class="block w-full h-full">
            <img src="{{ $imageUrl }}"
                 alt="{{ $property->title }}"
                 loading="lazy"
                 decoding="async"
                 onerror="this.onerror=null;this.src='/images/property-fallback.svg';"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
        </a>

        @if($isSponsored)
            <div class="absolute top-3 left-3 flex items-center gap-1 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-fixed font-label-sm text-label-sm font-bold shadow-md">
                <span class="material-symbols-outlined text-[16px]">bolt</span>
                <span>SPONSORED LISTING</span>
            </div>
        @elseif($property->is_featured && ! $isDirectOwner)
            <div class="absolute top-3 left-3 flex items-center gap-1 px-2.5 py-1 rounded-full bg-primary-container text-on-primary font-label-sm text-label-sm font-bold shadow-md">
                <span class="material-symbols-outlined text-[16px]">stars</span>
                <span>FEATURED EXCLUSIVE</span>
            </div>
        @elseif($isDirectOwner)
            <div class="absolute top-3 left-3 flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container-lowest/90 backdrop-blur-md text-primary font-label-sm text-label-sm font-bold shadow-sm">
                <span class="material-symbols-outlined text-[16px] text-primary-container">verified</span>
                <span>Verified Owner Listing</span>
            </div>
        @else
            <div class="absolute top-3 left-3 flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container-lowest/90 backdrop-blur-md text-on-surface font-label-sm text-label-sm font-semibold shadow-sm">
                <span class="material-symbols-outlined text-[16px] text-primary-container">{{ $isMonthly ? 'key' : 'verified' }}</span>
                <span>{{ $isMonthly ? 'Verified Rental' : 'RAJUK Checked' }}</span>
            </div>
        @endif

        <button
            type="button"
            data-save-property
            data-save-url="{{ $saveUrl }}"
            data-login-url="{{ $loginUrl }}"
            data-auth="{{ auth()->check() ? '1' : '0' }}"
            data-saved="{{ $isSaved ? '1' : '0' }}"
            aria-label="Save Property"
            class="save-btn absolute top-3 right-3 w-9 h-9 rounded-full bg-surface-container-lowest/80 backdrop-blur-md {{ $isSaved ? 'text-highlight-red' : 'text-outline hover:text-highlight-red' }} flex items-center justify-center transition-colors shadow-sm cursor-pointer">
            <span class="material-symbols-outlined text-[20px]" @if($isSaved) style="font-variation-settings: 'FILL' 1;" @endif>bookmark</span>
        </button>

        <div class="absolute bottom-3 left-3 px-2 py-0.5 rounded bg-on-surface/80 backdrop-blur-sm text-surface-container-lowest font-label-sm text-label-sm">
            {{ $localityText }}
        </div>
    </div>

    <div class="p-space-md flex-1 flex flex-col justify-between">
        <div>
            <div class="flex items-baseline justify-between mb-1">
                <span class="font-numeral-lg text-numeral-lg {{ $isSponsored ? 'text-secondary' : 'text-primary' }} font-bold tabular-nums">{{ $priceEn }}</span>
                <span class="font-label-sm text-label-sm {{ $isSponsored ? 'text-primary font-semibold' : 'text-outline' }}">
                    {{ $isSponsored ? 'Promoted Listing' : $ppsEn }}
                </span>
            </div>
            <h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold group-hover:text-primary transition-colors line-clamp-1">
                <a href="{{ $detailUrl }}">{{ $property->title }}</a>
            </h3>
            <p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2 mt-1">
                {{ $property->description }}
            </p>
        </div>

        <div class="pt-space-md mt-space-md border-t border-surface-container">
            <div class="flex items-center justify-between text-on-surface-variant font-label-md text-label-md mb-space-md">
                @if($property->bedrooms)
                    <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">bed</span> {{ $property->bedrooms }} {{ $property->bedrooms === 1 ? 'Bed' : 'Beds' }}</span>
                @else
                    <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">domain</span> {{ $property->category?->name_en ?? 'Space' }}</span>
                @endif
                @if($property->bathrooms)
                    <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">bathtub</span> {{ $property->bathrooms }} {{ $property->bathrooms === 1 ? 'Bath' : 'Baths' }}</span>
                @else
                    <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">local_parking</span> {{ $property->parking_spaces ?? 0 }} Parking</span>
                @endif
                <span class="inline-flex items-center gap-1 tabular-nums"><span class="material-symbols-outlined text-[18px]">aspect_ratio</span> {{ $sizeDisplay }}</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ $detailUrl }}#contact-seller" class="flex-1 h-10 bg-primary-container text-on-primary hover:bg-primary font-label-md text-label-md rounded-xl transition-all shadow-sm flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px]">call</span>
                    <span>{{ $isDirectOwner ? 'Direct Call (Owner)' : 'Contact Seller' }}</span>
                </a>
                <a href="{{ $detailUrl }}" class="h-10 px-3 bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md rounded-xl transition-colors flex items-center justify-center">
                    Details
                </a>
            </div>
        </div>
    </div>
</div>
@else
<article data-motion-reveal
         class="property-card group bg-surface-container-lowest rounded-2xl overflow-hidden shadow-[0_4px_20px_-2px_rgba(25,28,30,0.05)] hover:shadow-[0_12px_32px_-4px_rgba(25,28,30,0.1)] hover:-translate-y-0.5 transition-all duration-300 border {{ $isSponsored ? 'border-secondary-container/40' : 'border-outline-variant/40' }} flex flex-col"
         data-type="{{ $dataType }}">
    <!-- Media Area -->
    <div class="relative w-full h-56 overflow-hidden bg-surface-container">
        <a href="{{ $detailUrl }}" class="block w-full h-full">
            <img alt="{{ $property->title }}"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                 loading="lazy"
                 decoding="async"
                 onerror="this.onerror=null;this.src='/images/property-fallback.svg';"
                 src="{{ $imageUrl }}">
        </a>

        <!-- Status Overlays -->
        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
            @if($isSponsored)
                <span class="px-2.5 py-1 rounded-md bg-secondary-container text-on-secondary-container font-label-sm text-[11px] font-bold tracking-wide flex items-center gap-1 shadow-sm">
                    <span class="material-symbols-outlined text-[13px]">stars</span> SPONSORED • BOOST
                </span>
            @elseif($isDirectOwner)
                <span class="px-2.5 py-1 rounded-md bg-[#007A40] text-on-primary font-label-sm text-[11px] font-bold tracking-wide flex items-center gap-1 shadow-sm">
                    <span class="material-symbols-outlined text-[13px]">verified_user</span> DIRECT OWNER
                </span>
            @elseif($isMonthly)
                <span class="px-2.5 py-1 rounded-md bg-surface-tint text-on-primary font-label-sm text-[11px] font-bold tracking-wide flex items-center gap-1 shadow-sm">
                    <span class="material-symbols-outlined text-[13px]">key</span> {{ strtoupper($property->intent) }}
                </span>
            @elseif($property->category?->group_type === 'commercial')
                <span class="px-2.5 py-1 rounded-md bg-inverse-surface text-inverse-on-surface font-label-sm text-[11px] font-bold tracking-wide flex items-center gap-1 shadow-sm">
                    <span class="material-symbols-outlined text-[13px]">domain</span> COMMERCIAL
                </span>
            @endif

            @if($property->construction_status === 'ready')
                <span class="px-2.5 py-1 rounded-md bg-surface-container-lowest/90 backdrop-blur text-primary font-label-sm text-[11px] font-bold shadow-sm">
                    READY TO MOVE
                </span>
            @elseif($property->construction_status)
                <span class="px-2.5 py-1 rounded-md bg-primary text-on-primary font-label-sm text-[11px] font-bold shadow-sm uppercase">
                    {{ str_replace('_', ' ', $property->construction_status) }}
                </span>
            @endif
        </div>

        <button
            type="button"
            data-save-property
            data-save-url="{{ $saveUrl }}"
            data-login-url="{{ $loginUrl }}"
            data-auth="{{ auth()->check() ? '1' : '0' }}"
            data-saved="{{ $isSaved ? '1' : '0' }}"
            aria-label="Save Property"
            class="save-btn absolute top-3 right-3 w-9 h-9 rounded-full bg-surface-container-lowest/80 backdrop-blur hover:bg-surface-container-lowest {{ $isSaved ? 'text-highlight-red' : 'text-on-surface-variant hover:text-highlight-red' }} flex items-center justify-center transition-all shadow-sm cursor-pointer">
            <span class="material-symbols-outlined text-[20px]" @if($isSaved) style="font-variation-settings: 'FILL' 1;" @endif>favorite</span>
        </button>

        @if($property->is_rajuk_approved || $isVerified)
            <div class="absolute bottom-3 left-3">
                <span class="px-2 py-0.5 rounded bg-inverse-surface/80 backdrop-blur text-inverse-on-surface font-label-sm text-[10px] tracking-wider font-semibold">
                    {{ $property->is_rajuk_approved ? 'RAJUK APPROVED • MUTATION DONE' : 'VERIFIED DEED & OWNERSHIP' }}
                </span>
            </div>
        @endif
    </div>

    <!-- Content Area -->
    <div class="p-space-md flex flex-col flex-grow justify-between gap-space-sm">
        <div>
            <div class="flex items-baseline justify-between gap-2 mb-1">
                <div class="flex items-baseline gap-1">
                    <span class="font-headline-lg text-headline-md {{ $isSponsored ? 'text-secondary' : 'text-primary' }} font-bold tabular-nums">{{ $priceBn }}</span>
                    @if($ppsBn)
                        <span class="font-label-sm text-label-sm text-on-surface-variant font-normal">{{ $ppsBn }}</span>
                    @endif
                </div>
                @if($isVerified)
                    <span class="px-2 py-0.5 rounded bg-primary-fixed/30 text-on-primary-fixed font-label-sm text-[11px] font-semibold">ভেরিফাইড</span>
                @endif
            </div>
            <h3 class="font-headline-sm text-[17px] text-on-surface font-bold leading-snug hover:text-primary transition-colors cursor-pointer line-clamp-2">
                <a href="{{ $detailUrl }}">{{ $property->title_bn ?: $property->title }}</a>
            </h3>
            <p class="font-body-sm text-[13px] text-on-surface-variant mt-1 flex items-center gap-1">
                <span class="material-symbols-outlined text-[15px] text-primary">location_on</span>
                <span>{{ $localityBn }}{{ $property->area?->district ? ', '.$property->area->district->name_bn : '' }}</span>
                <span class="text-outline">•</span>
                <span class="truncate text-outline">{{ $orgName }}</span>
            </p>
        </div>

        <!-- Property Specs Matrix -->
        <div class="grid grid-cols-4 gap-2 py-2.5 border-y border-surface-container text-center">
            <div class="flex flex-col items-center">
                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">{{ $property->bedrooms ? 'bed' : 'corporate_fare' }}</span>
                <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">
                    {{ $property->bedrooms ? PriceFormatter::toBengaliDigits($property->bedrooms).' বেড' : ($property->category?->name_en ?? 'Space') }}
                </span>
            </div>
            <div class="flex flex-col items-center">
                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">bathtub</span>
                <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">
                    {{ $property->bathrooms ? PriceFormatter::toBengaliDigits($property->bathrooms).' বাথ' : '—' }}
                </span>
            </div>
            <div class="flex flex-col items-center">
                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">square_foot</span>
                <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">{{ PriceFormatter::toBengaliDigits($sizeDisplay) }}</span>
            </div>
            <div class="flex flex-col items-center">
                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">directions_car</span>
                <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">
                    {{ $property->parking_spaces ? PriceFormatter::toBengaliDigits($property->parking_spaces).' পার্কিং' : 'স্ট্যান্ডার্ড' }}
                </span>
            </div>
        </div>

        <!-- Action CTAs -->
        <div class="flex items-center gap-2 pt-1">
            <a href="{{ $detailUrl }}#contact-seller"
               class="flex-1 h-10 rounded-xl {{ $isSponsored ? 'bg-secondary-container hover:bg-secondary-fixed-dim text-on-secondary-container' : 'bg-primary hover:bg-primary-container text-on-primary' }} font-label-md text-label-md font-bold flex items-center justify-center gap-1.5 transition-all shadow-[0_2px_8px_rgba(0,109,56,0.2)]">
                <span class="material-symbols-outlined text-[18px]">call</span>
                <span>{{ $isDirectOwner ? 'Direct Call (Owner)' : 'Enquire Now' }}</span>
            </a>
            <a href="{{ $detailUrl }}"
               class="h-10 px-3 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md font-semibold flex items-center justify-center gap-1 transition-all">
                <span>Details</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </a>
        </div>
    </div>
</article>
@endif
