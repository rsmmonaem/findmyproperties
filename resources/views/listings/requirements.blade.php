@extends('layouts.app')

@section('title', 'Verified Buyer Requirements & Demand Board | findmyproperties.xyz')
@section('meta_description', 'Browse active verified buyer and tenant property requirements across Dhaka, Chattogram, and Sylhet or publish your own requirement.')

@push('meta')
    <link rel="canonical" href="{{ route('requirements.index') }}">
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
@php
    use App\Modules\Marketplace\Support\PriceFormatter;
    $loginUrl = \Illuminate\Support\Facades\Route::has('login') ? route('login') : route('home');
@endphp

<x-layout.header variant="explorer" active-nav="requirements" :saved-count="$userSavedCount" />

<main class="w-full pt-20 bg-surface">
    <div x-data="{ postModalOpen: {{ $errors->any() ? 'true' : 'false' }} }" class="max-w-[1440px] mx-auto px-gutter-mobile md:px-margin py-space-xl">
        <!-- Top Header -->
        <div class="bg-surface-container-lowest rounded-2xl p-space-lg border border-outline-variant/40 shadow-sm mb-space-lg flex flex-col md:flex-row md:items-center justify-between gap-space-md">
            <div>
                <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 font-label-sm text-label-sm text-on-surface-variant mb-2">
                    <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="text-on-surface font-semibold">Buyer Requirements</span>
                </nav>
                <h1 data-motion-hero class="font-headline-lg text-headline-lg text-on-surface font-bold tracking-tight">
                    Verified <span class="text-primary-container">Buyer Requirements</span> &amp; Demand Exchange
                </h1>
                <p data-motion-hero class="font-body-md text-body-md text-on-surface-variant mt-1">
                    ক্রেতাদের প্রকৃত প্রপার্টি চাহিদা দেখুন অথবা আপনার পছন্দের লোকেশন ও বাজেট অনুযায়ী রিকোয়ারমেন্ট পোস্ট করুন।
                </p>
            </div>

            <div class="shrink-0">
                @auth
                    <button type="button"
                            @click="postModalOpen = true"
                            class="h-12 px-5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-md text-label-md font-bold flex items-center gap-2 shadow-[0_4px_12px_rgba(0,168,89,0.28)] cursor-pointer transition-all">
                        <span class="material-symbols-outlined text-[20px]">add_circle</span>
                        <span>Post Your Requirement</span>
                    </button>
                @else
                    <a href="{{ $loginUrl }}"
                       class="h-12 px-5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-md text-label-md font-bold flex items-center gap-2 shadow-[0_4px_12px_rgba(0,168,89,0.28)] transition-all">
                        <span class="material-symbols-outlined text-[20px]">login</span>
                        <span>Sign In to Post Requirement</span>
                    </a>
                @endauth
            </div>
        </div>

        @if(session('requirement_success'))
            <div class="mb-space-lg p-4 rounded-xl bg-primary-fixed/40 border border-primary/20 text-on-primary-fixed font-label-md text-label-md flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[20px]">check_circle</span>
                <span>{{ session('requirement_success') }}</span>
            </div>
        @endif

        <!-- Filter Bar -->
        <form action="{{ route('requirements.index') }}" method="GET" class="bg-surface-container-lowest rounded-2xl p-space-md border border-outline-variant/40 shadow-sm mb-space-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search title or ref code..."
                   class="h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">

            <select name="intent" class="h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                <option value="">All Intents (Buy &amp; Rent)</option>
                <option value="buy" @selected(($filters['intent'] ?? '') === 'buy')>Buy (ক্রয়)</option>
                <option value="rent" @selected(($filters['intent'] ?? '') === 'rent')>Rent (ভাড়া)</option>
            </select>

            <select name="area" class="h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                <option value="">All Prime Areas</option>
                @foreach($areas as $area)
                    <option value="{{ $area->slug }}" @selected(($filters['area'] ?? '') === $area->slug)>{{ $area->name_en }}</option>
                @endforeach
            </select>

            <select name="category" class="h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name_en }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 h-11 rounded-xl bg-primary hover:bg-primary-container text-on-primary font-label-md text-label-md font-bold cursor-pointer transition-colors">
                    Filter Demands
                </button>
                <a href="{{ route('requirements.index') }}" class="h-11 px-3 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface font-label-sm text-label-sm flex items-center justify-center">
                    Reset
                </a>
            </div>
        </form>

        <!-- Requirements Grid -->
        @if($requirements->isEmpty())
            <div class="bg-surface-container-lowest rounded-2xl p-space-xl text-center border border-outline-variant/40">
                <span class="material-symbols-outlined text-[40px] text-outline mb-2">person_search</span>
                <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">No matching buyer requirements found</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Try clearing filters or post a new buyer requirement.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-lg">
                @foreach($requirements as $req)
                    <article data-motion-reveal class="bg-surface-container-lowest rounded-2xl p-space-lg border border-outline-variant/40 shadow-[0_4px_20px_-2px_rgba(25,28,30,0.05)] flex flex-col justify-between gap-space-md">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-space-sm border-b border-surface-container">
                                <div class="flex items-center gap-2">
                                    @if($req->urgency === 'urgent')
                                        <span class="px-2.5 py-0.5 rounded-full bg-highlight-red text-on-error font-label-sm text-[11px] font-bold">URGENT</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-primary-fixed/40 text-on-primary-fixed font-label-sm text-[11px] font-bold uppercase">{{ str_replace('_', ' ', $req->urgency) }}</span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface font-label-sm text-[11px] font-semibold uppercase">
                                        {{ $req->intent }} • {{ $req->category?->name_en ?? 'Property' }}
                                    </span>
                                </div>
                                <span class="font-label-sm text-label-sm text-outline font-semibold">#{{ $req->reference_code }}</span>
                            </div>

                            <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold mt-space-sm">
                                {{ $req->title }}
                            </h2>

                            @if($req->description)
                                <p class="font-body-sm text-body-sm text-on-surface-variant mt-2 leading-relaxed">
                                    {{ $req->description }}
                                </p>
                            @endif
                        </div>

                        <div class="space-y-space-sm">
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 p-3 rounded-xl bg-surface-container-low">
                                <div>
                                    <span class="font-label-sm text-[10px] text-outline uppercase block">Budget Ceiling</span>
                                    <span class="font-label-md text-label-md text-primary font-bold tabular-nums">
                                        {{ PriceFormatter::formatBdt($req->budget_max, $req->intent === 'rent') }}
                                    </span>
                                </div>
                                <div>
                                    <span class="font-label-sm text-[10px] text-outline uppercase block">Target Zone</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold">
                                        {{ $req->area?->name_en ?? ($req->district?->name_en ?? 'Flexible') }}
                                    </span>
                                </div>
                                <div>
                                    <span class="font-label-sm text-[10px] text-outline uppercase block">Specs</span>
                                    <span class="font-label-md text-label-md text-on-surface font-bold tabular-nums">
                                        {{ $req->min_bedrooms ? $req->min_bedrooms.'+ Beds' : 'Any' }}
                                        {{ $req->min_size_sqft ? ' • '.number_format((float) $req->min_size_sqft).'+ sqft' : '' }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs text-on-surface-variant">
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[15px] text-primary">shield_person</span>
                                    <span>Buyer identity protected • {{ ucfirst(str_replace('_', ' ', $req->payment_method)) }}</span>
                                </span>
                                <a href="{{ route('listings.index', array_filter(['intent' => $req->intent, 'area' => $req->area?->slug, 'category' => $req->category?->slug])) }}"
                                   class="font-label-md text-label-md text-primary font-bold hover:underline">
                                    Browse Matching Supply →
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if($requirements->hasPages())
                <div class="mt-space-lg">
                    {{ $requirements->links() }}
                </div>
            @endif
        @endif

        <!-- Publish Requirement Modal -->
        @auth
        <div x-show="postModalOpen"
             x-cloak
             @keydown.escape.window="postModalOpen = false"
             class="fixed inset-0 z-50 bg-on-surface/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.outside="postModalOpen = false" class="bg-surface-container-lowest rounded-2xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-space-lg shadow-2xl border border-outline-variant/40">
                <div class="flex items-center justify-between pb-space-sm mb-space-md border-b border-surface-container">
                    <div>
                        <span class="font-label-sm text-label-sm text-primary uppercase font-bold block">Buyer Demand Exchange</span>
                        <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Post Your Property Requirement</h2>
                    </div>
                    <button type="button" @click="postModalOpen = false" aria-label="Close Modal" class="p-1.5 rounded-lg hover:bg-surface-container text-on-surface-variant cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                @if($errors->any())
                    <div class="mb-space-md p-3 rounded-xl bg-error-container text-on-error-container font-body-sm text-body-sm">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('requirements.store') }}" method="POST" class="space-y-space-sm">
                    @csrf
                    <div>
                        <label for="req-title" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Requirement Headline <span class="text-highlight-red">*</span></label>
                        <input id="req-title" name="title" type="text" required value="{{ old('title') }}"
                               placeholder="e.g. Ready 3-Bed Family Apartment in Dhanmondi or Uttara"
                               class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-md text-body-md text-on-surface outline-none focus:border-primary">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="req-intent" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Intent <span class="text-highlight-red">*</span></label>
                            <select id="req-intent" name="intent" required class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                                <option value="buy" @selected(old('intent', 'buy') === 'buy')>Buy (ক্রয়)</option>
                                <option value="rent" @selected(old('intent') === 'rent')>Rent (ভাড়া)</option>
                            </select>
                        </div>
                        <div>
                            <label for="req-category" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Category</label>
                            <select id="req-category" name="category_id" class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                                <option value="">Any Category</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('category_id') === $cat->id)>{{ $cat->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="req-area" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Preferred Area</label>
                            <select id="req-area" name="area_id" class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                                <option value="">Flexible / Any</option>
                                @foreach($areas as $area)
                                    <option value="{{ $area->id }}" @selected(old('area_id') === $area->id)>{{ $area->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="req-budget-min" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Min Budget (BDT)</label>
                            <input id="req-budget-min" name="budget_min" type="number" min="0" value="{{ old('budget_min') }}" placeholder="e.g. 10000000"
                                   class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                        </div>
                        <div>
                            <label for="req-budget-max" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Max Budget (BDT) <span class="text-highlight-red">*</span></label>
                            <input id="req-budget-max" name="budget_max" type="number" min="1000" required value="{{ old('budget_max') }}" placeholder="e.g. 25000000"
                                   class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label for="req-size-min" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Min Sqft</label>
                            <input id="req-size-min" name="min_size_sqft" type="number" min="50" value="{{ old('min_size_sqft') }}" placeholder="1500"
                                   class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                        </div>
                        <div>
                            <label for="req-size-max" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Max Sqft</label>
                            <input id="req-size-max" name="max_size_sqft" type="number" min="50" value="{{ old('max_size_sqft') }}" placeholder="2500"
                                   class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                        </div>
                        <div>
                            <label for="req-beds" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Min Beds</label>
                            <input id="req-beds" name="min_bedrooms" type="number" min="1" max="20" value="{{ old('min_bedrooms') }}" placeholder="3"
                                   class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                        </div>
                        <div>
                            <label for="req-urgency" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Urgency</label>
                            <select id="req-urgency" name="urgency" class="w-full h-11 px-2 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                                <option value="normal" @selected(old('urgency', 'normal') === 'normal')>Normal</option>
                                <option value="within_1_month" @selected(old('urgency') === 'within_1_month')>Within 1 Month</option>
                                <option value="urgent" @selected(old('urgency') === 'urgent')>Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="req-payment" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Payment Method</label>
                            <select id="req-payment" name="payment_method" class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                                <option value="cash_or_loan" @selected(old('payment_method', 'cash_or_loan') === 'cash_or_loan')>Cash or Bank Loan</option>
                                <option value="cash" @selected(old('payment_method') === 'cash')>Full Cash Ready</option>
                                <option value="loan" @selected(old('payment_method') === 'loan')>Home Loan</option>
                            </select>
                        </div>
                        <div>
                            <label for="req-privacy" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Privacy Level</label>
                            <select id="req-privacy" name="privacy_level" class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">
                                <option value="anonymized_public" @selected(old('privacy_level', 'anonymized_public') === 'anonymized_public')>Anonymized Public Board</option>
                                <option value="verified_sellers" @selected(old('privacy_level') === 'verified_sellers')>Verified Sellers Only</option>
                                <option value="agents_only" @selected(old('privacy_level') === 'agents_only')>Verified Agents Only</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="req-description" class="font-label-sm text-label-sm text-on-surface-variant font-semibold block mb-1">Additional Notes</label>
                        <textarea id="req-description" name="description" rows="3" placeholder="Mention preferred road/block, facing, parking, or handover timeline..."
                                  class="w-full p-3 rounded-xl bg-surface-container-low border border-outline-variant/50 font-body-sm text-body-sm text-on-surface outline-none focus:border-primary">{{ old('description') }}</textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="postModalOpen = false" class="h-10 px-4 rounded-xl bg-surface-container hover:bg-surface-container-high font-label-md text-label-md text-on-surface cursor-pointer">Cancel</button>
                        <button type="submit" class="h-11 px-6 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-md text-label-md font-bold cursor-pointer">Publish Requirement</button>
                    </div>
                </form>
            </div>
        </div>
        @endauth
    </div>
</main>

<x-layout.footer variant="explorer" />
@endsection
