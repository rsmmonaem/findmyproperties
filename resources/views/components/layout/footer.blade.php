@props([
    'variant' => 'home',
    'noMargin' => false,
])

@php
    $crmUrl = \Illuminate\Support\Facades\Route::has('crm.dashboard')
        ? route('crm.dashboard')
        : (\Illuminate\Support\Facades\Route::has('dashboard')
            ? route('dashboard')
            : (\Illuminate\Support\Facades\Route::has('login') ? route('login') : route('home')));
    $adsUrl = \Illuminate\Support\Facades\Route::has('ads.index')
        ? route('ads.index')
        : route('home').'#native-boost';
@endphp

@if($variant === 'explorer')
<footer class="w-full bg-surface-container-low text-on-surface shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
    <div class="w-full px-gutter-mobile md:px-margin py-8 md:py-margin">
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-x-4 gap-y-7 md:gap-gutter mb-8 md:mb-margin">
            <div class="col-span-2 lg:col-span-2 space-y-space-md">
                <div class="flex items-center gap-2.5">
                    <img alt="findmyproperties.xyz logo" class="w-9 h-9 rounded-xl object-cover shadow-sm shrink-0" src="/images/logo.jpg">
                    <span class="font-headline-sm text-headline-sm text-on-surface font-bold">findmyproperties<span class="text-primary-container">.xyz</span></span>
                </div>
                <p class="font-body-sm text-body-sm text-on-surface-variant max-w-md">
                    Bangladesh's premier next-generation real estate catalog and high-precision verification exchange. Empowering genuine property seekers, validated sellers, and top-tier broker syndicates across Dhaka and Chattogram.
                </p>
                <div class="flex flex-wrap items-center gap-2 pt-space-xs">
                    <span class="px-2.5 py-1 rounded-full bg-surface-container-high text-primary font-label-sm text-label-sm flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">verified_user</span> Escrow Guarantee Ready
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-surface-container-high text-secondary font-label-sm text-label-sm flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">bolt</span> High-Speed Boost
                    </span>
                </div>
            </div>
            <div>
                <h4 class="font-headline-sm text-[15px] sm:text-[16px] text-on-surface mb-space-sm font-bold">Dhaka Prime Zones</h4>
                <ul class="space-y-1.5 font-body-sm text-[12.5px] sm:text-body-sm text-on-surface-variant">
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['area' => 'gulshan']) }}">Gulshan 1 &amp; 2 Diplomatic</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['area' => 'banani']) }}">Banani Presidential Zone</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['area' => 'dhanmondi']) }}">Dhanmondi Lake Enclave</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['area' => 'bashundhara-ra']) }}">Bashundhara R/A Blocks</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['area' => 'uttara']) }}">Uttara Sectors 1-18</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['area' => 'mirpur']) }}">Mirpur DOHS &amp; Purbachal</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-headline-sm text-[15px] sm:text-[16px] text-on-surface mb-space-sm font-bold">Portals &amp; Operations</h4>
                <ul class="space-y-1.5 font-body-sm text-[12.5px] sm:text-body-sm text-on-surface-variant">
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['intent' => 'commercial']) }}">Commercial Leasing Hub</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['posted_by' => ['developer']]) }}">Developer Direct Launch</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('requirements.index') }}">Buyer Requirements Board</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ $crmUrl }}">My Portal CRM Suite</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['verified_only' => 1]) }}">Title Deed Verification Desk</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['intent' => 'land']) }}">Land &amp; Plots Registry</a></li>
                </ul>
            </div>
            <div class="col-span-2 lg:col-span-1">
                <h4 class="font-headline-sm text-[15px] sm:text-[16px] text-on-surface mb-space-sm font-bold">Sponsor Network</h4>
                <ul class="grid grid-cols-2 lg:grid-cols-1 gap-x-4 gap-y-1.5 font-body-sm text-[12.5px] sm:text-body-sm text-on-surface-variant">
                    <li><a class="hover:text-on-surface transition-colors" href="{{ $adsUrl }}">Native Ads Self-Serve</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ $adsUrl }}">Featured Spotlight Engine</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['verified_only' => 1]) }}">Bank Mortgage Ready</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('requirements.index') }}">Reverse Buyer Demands</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['category' => 'duplex']) }}">Architect &amp; Duplex Desk</a></li>
                    <li><a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['posted_by' => ['agent']]) }}">Verified Broker Network</a></li>
                </ul>
            </div>
        </div>
        <div class="pt-space-lg bg-surface-container rounded-2xl p-space-md flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md mb-space-lg">
            <div class="flex items-start sm:items-center gap-space-sm">
                <span class="material-symbols-outlined text-[28px] text-primary-container shrink-0">security</span>
                <div>
                    <div class="font-headline-sm text-[15px] text-on-surface font-bold">findmyproperties.xyz Escrow Guarantee &amp; Title Protection</div>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">All earnest deposits and token bookings are safeguarded through central Bangladesh regulatory escrow protocols.</p>
                </div>
            </div>
            <a href="{{ route('listings.index', ['verified_only' => 1]) }}" class="w-full md:w-auto text-center px-4 py-2.5 rounded-xl bg-surface-container-lowest font-label-md text-label-md text-on-surface hover:bg-surface-bright transition-all shadow-[0_1px_4px_rgba(25,28,30,0.06)] shrink-0">
                Learn About Escrow
            </a>
        </div>
        <div class="flex flex-col md:flex-row items-center justify-between gap-3 pt-space-md text-on-surface-variant font-label-sm text-label-sm text-center md:text-left">
            <div>© {{ date('Y') }} findmyproperties.xyz All rights reserved. Registered Property Portal in Dhaka, Bangladesh.</div>
            <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-2">
                <a class="hover:text-on-surface transition-colors" href="{{ route('home') }}">Terms of Service</a>
                <a class="hover:text-on-surface transition-colors" href="{{ route('home') }}">Privacy Policy</a>
                <a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['verified_only' => 1]) }}">Anti-Fraud Disclaimers</a>
                <a class="hover:text-on-surface transition-colors" href="{{ route('requirements.index') }}">Buyer Demand Exchange</a>
            </div>
        </div>
    </div>
</footer>
@else
<footer class="w-full bg-surface-container-low {{ $noMargin ? 'mt-0' : 'mt-space-xl' }} pt-8 md:pt-space-xl pb-8 md:pb-space-xl">
    <div class="w-full px-gutter-mobile md:px-gutter max-w-[1440px] mx-auto">
        <div class="bg-surface-container-lowest rounded-xl p-4 sm:p-space-lg mb-8 md:mb-space-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
            <div class="flex items-start sm:items-center gap-space-md">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-primary-fixed flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-primary text-[22px] sm:text-[24px]">verified</span>
                </div>
                <div>
                    <span class="font-headline-sm text-[16px] sm:text-headline-sm text-on-surface block font-bold">Live Verified Leads &amp; Direct Contact Guarantee</span>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">All properties on findmyproperties.xyz are inspected with genuine land title deed pedigree and direct owner access.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <span class="inline-flex items-center gap-1 bg-surface-container px-space-sm py-1 rounded-full font-label-sm text-label-sm text-on-surface-variant">
                    <span class="material-symbols-outlined text-primary-container text-[16px]">shield</span> Secured Escrow Flow
                </span>
                <span class="inline-flex items-center gap-1 bg-surface-container px-space-sm py-1 rounded-full font-label-sm text-label-sm text-on-surface-variant">
                    <span class="material-symbols-outlined text-primary-container text-[16px]">gavel</span> RAJUK Certified
                </span>
            </div>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-x-4 gap-y-7 lg:gap-space-lg mb-8 md:mb-space-xl">
            <div class="col-span-2 lg:col-span-1">
                <div class="flex items-center gap-2 mb-space-sm">
                    <img alt="findmyproperties.xyz logo" class="w-8 h-8 rounded-lg object-cover shadow-sm shrink-0" src="/images/logo.jpg">
                    <span class="font-headline-sm text-headline-sm text-primary tracking-tight font-bold">findmyproperties.xyz</span>
                </div>
                <p class="font-body-sm text-body-sm text-on-surface-variant mb-space-md">The ultra-prime property ecosystem engineered for Bangladesh’s elite buyers, NRB investors, verified landowners, and developers.</p>
                <span class="font-label-sm text-label-sm text-outline uppercase tracking-wider block mb-1">GTM Tracking &amp; Compliance</span>
                <span class="inline-block font-label-sm text-label-sm text-on-surface-variant bg-surface-container px-space-sm py-0.5 rounded">Direct Owner Handshake Active</span>
            </div>
            <div>
                <span class="font-label-md text-[12px] sm:text-label-md text-on-surface font-bold uppercase tracking-wider block mb-space-sm">Dhaka Prime Zones</span>
                <ul class="space-y-1.5 font-body-sm text-[12.5px] sm:text-body-sm text-on-surface-variant">
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['area' => 'gulshan']) }}">Gulshan Diplomatic Zone</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['area' => 'banani']) }}">Banani Lake View Suites</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['area' => 'dhanmondi']) }}">Dhanmondi Residential</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['area' => 'uttara']) }}">Uttara Sectors 1-18</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['area' => 'bashundhara-ra']) }}">Bashundhara R/A Blocks</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['area' => 'baridhara']) }}">Baridhara Diplomatic Enclave</a></li>
                </ul>
            </div>
            <div>
                <span class="font-label-md text-[12px] sm:text-label-md text-on-surface font-bold uppercase tracking-wider block mb-space-sm">Portals &amp; Operations</span>
                <ul class="space-y-1.5 font-body-sm text-[12.5px] sm:text-body-sm text-on-surface-variant">
                    <li><a class="hover:text-primary transition-colors" href="{{ route('requirements.index') }}">Buyer Requirements Board</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ $crmUrl }}">Seller &amp; Landlord CRM</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['posted_by' => ['agent']]) }}">Agent Partnership Network</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['verified_only' => 1]) }}">Verified Deed Directory</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['intent' => 'land']) }}">RAJUK Plots &amp; Land</a></li>
                    <li><a class="hover:text-primary transition-colors" href="{{ route('listings.index', ['intent' => 'commercial']) }}">Commercial Office Parks</a></li>
                </ul>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <span class="font-label-md text-[12px] sm:text-label-md text-on-surface font-bold uppercase tracking-wider block mb-space-sm">Native Sponsor Network</span>
                <div class="bg-surface-container-lowest p-space-sm rounded-lg shadow-[0_1px_8px_rgba(0,0,0,0.04)] mb-space-xs">
                    <span class="font-label-sm text-label-sm text-highlight-red font-bold uppercase block">Zero Third-Party Ads</span>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Promote your residential towers and land banks directly to pre-qualified high net-worth investors.</p>
                    <a class="inline-flex items-center gap-1 font-label-md text-label-md text-primary font-bold mt-space-xs hover:underline" href="{{ $adsUrl }}">
                        <span>Launch Direct Boost</span>
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </a>
                </div>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <span class="font-label-md text-[12px] sm:text-label-md text-on-surface font-bold uppercase tracking-wider block mb-space-sm">Support &amp; Concierge</span>
                <p class="font-body-sm text-body-sm text-on-surface-variant mb-space-xs">House 11, Road 3A, Sector 15, Uttara, Bangladesh 1230</p>
                <p class="font-body-sm text-body-sm text-on-surface-variant mb-space-xs">Hotline: 01969-101010 / +880 1901-129884</p>
                <p class="font-body-sm text-body-sm text-on-surface-variant mb-space-md">info@findmyproperties.xyz</p>
                <div class="flex items-center gap-space-xs">
                    <a aria-label="Facebook Page" href="https://www.facebook.com/FindMyProperties.xyz" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-full bg-surface-container flex items-center justify-center text-outline hover:text-primary transition-colors"><span class="material-symbols-outlined text-[18px]">share</span></a>
                    <a aria-label="Email Support" href="mailto:info@findmyproperties.xyz" class="w-8 h-8 rounded-full bg-surface-container flex items-center justify-center text-outline hover:text-primary transition-colors"><span class="material-symbols-outlined text-[18px]">mail</span></a>
                    <a aria-label="Phone Support" href="tel:+8801969101010" class="w-8 h-8 rounded-full bg-surface-container flex items-center justify-center text-outline hover:text-primary transition-colors"><span class="material-symbols-outlined text-[18px]">call</span></a>
                    <a aria-label="Verified Security" href="{{ route('listings.index', ['verified_only' => 1]) }}" class="w-8 h-8 rounded-full bg-surface-container flex items-center justify-center text-outline hover:text-primary transition-colors"><span class="material-symbols-outlined text-[18px]">security</span></a>
                </div>
            </div>
        </div>
        <div class="pt-space-md border-t border-surface-container flex flex-col sm:flex-row items-center justify-between gap-3 font-label-sm text-label-sm text-outline text-center sm:text-left">
            <div>© {{ date('Y') }} findmyproperties.xyz All rights reserved. Registered Real Estate Portal under Dhaka North City Corporation.</div>
            <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-2">
                <a class="hover:text-on-surface transition-colors" href="{{ route('home') }}">Privacy Policy</a>
                <a class="hover:text-on-surface transition-colors" href="{{ route('listings.index', ['verified_only' => 1]) }}">Listing Compliance</a>
                <a class="hover:text-on-surface transition-colors" href="{{ route('home') }}">Terms of Service</a>
                <a class="hover:text-on-surface transition-colors" href="{{ route('requirements.index') }}">Buyer Requirements</a>
            </div>
        </div>
    </div>
</footer>
@endif
