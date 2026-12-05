@props([
    'criteria',
    'areas',
    'categories',
    'totalResults' => 0,
])

@php
    use App\Modules\Marketplace\Support\PriceFormatter;
    $currentIntent = $criteria->intent ?? 'buy';
    $isMonthly = PriceFormatter::isMonthlyIntent($currentIntent);
    $bnTotal = PriceFormatter::toBengaliDigits(number_format($totalResults));
    $selectedCategory = $criteria->categorySlugs[0] ?? '';
@endphp

<!-- Mobile Filter Trigger Button -->
<div class="lg:hidden flex items-center justify-between bg-surface-container-lowest p-3 rounded-2xl border border-outline-variant/50 shadow-sm">
    <div class="flex items-center gap-2">
        <span class="material-symbols-outlined text-primary-container text-[20px]">manage_search</span>
        <span class="font-headline-sm text-[15px] text-on-surface font-bold">ফিল্টার কনসোল</span>
    </div>
    <button aria-controls="filterSidebar" aria-expanded="false" class="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary-container text-on-primary font-label-md text-xs font-bold shadow-sm active:scale-95 transition-all" id="mobileFilterOpenBtn" type="button">
        <span class="material-symbols-outlined text-[18px]">tune</span>
        <span>ফিল্টার খুলুন</span>
    </button>
</div>

<!-- Sticky Filter Sidebar Console (Modal on Mobile, Sticky Sidebar on Desktop) -->
<aside class="hidden lg:block fixed inset-0 z-50 lg:static lg:z-auto lg:col-span-4 xl:col-span-3 bg-surface-container-lowest lg:rounded-2xl p-space-lg shadow-[0_4px_24px_-4px_rgba(25,28,30,0.06)] border border-outline-variant/50 lg:sticky lg:top-24 lg:max-h-[calc(100vh-6rem)] overflow-y-auto" id="filterSidebar">
    <!-- Sidebar Header -->
    <div class="flex items-center justify-between pb-space-sm mb-space-md border-b border-surface-container">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-primary-container text-[22px]">manage_search</span>
            <h2 class="font-headline-sm text-[18px] text-on-surface font-bold">ফিল্টার কনসোল</h2>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('listings.index') }}" class="font-label-sm text-label-sm text-highlight-red hover:underline flex items-center gap-1 font-semibold" id="resetFiltersBtn">
                <span class="material-symbols-outlined text-[14px]">refresh</span>
                Clear All
            </a>
            <button aria-label="Close Filters" class="lg:hidden p-1.5 rounded-xl bg-surface-container text-on-surface hover:bg-surface-container-high transition-colors" id="mobileFilterCloseBtn" type="button">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>
    </div>

    <form action="{{ route('listings.index') }}" method="GET" class="flex flex-col gap-space-md" id="propertyFilterForm">
        <input type="hidden" name="sort" value="{{ $criteria->sort }}">
        <input type="hidden" name="beds" id="bedsInput" value="{{ $criteria->minBeds ?? '' }}">

        <!-- Search Keyword Input -->
        <div class="flex flex-col gap-1">
            <label for="filterKeyword" class="font-label-md text-label-md text-on-surface">Search Keyword</label>
            <div class="relative">
                <input class="w-full h-11 px-3 pl-9 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface border border-outline-variant/60 focus:border-primary focus:bg-surface-container-lowest outline-none transition-all"
                       id="filterKeyword"
                       name="q"
                       value="{{ $criteria->keyword }}"
                       placeholder="Search text, project, street..."
                       type="text">
                <span class="material-symbols-outlined absolute left-2.5 top-3 text-[18px] text-on-surface-variant pointer-events-none">search</span>
            </div>
        </div>

        <!-- Purpose Radio Selector (Sale / Rent / Roommates) -->
        <div class="p-3 bg-surface-container-low rounded-xl flex flex-col gap-2">
            <span class="font-label-sm text-[12px] uppercase text-on-surface-variant tracking-wider font-bold">Purpose / লেনদেনের ধরন</span>
            <div class="grid grid-cols-3 gap-1">
                <label class="flex items-center gap-1.5 cursor-pointer p-1.5 rounded-lg hover:bg-surface-container transition-all">
                    <input @checked(in_array($currentIntent, ['buy', 'sell', 'commercial', 'land'], true) || $criteria->intent === null) class="accent-primary w-4 h-4" name="intent" type="radio" value="buy">
                    <span class="font-label-md text-label-md text-on-surface">Sale</span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer p-1.5 rounded-lg hover:bg-surface-container transition-all">
                    <input @checked(in_array($currentIntent, ['rent', 'lease'], true)) class="accent-primary w-4 h-4" name="intent" type="radio" value="rent">
                    <span class="font-label-md text-label-md text-on-surface">Rent</span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer p-1.5 rounded-lg hover:bg-surface-container transition-all">
                    <input @checked(in_array($currentIntent, ['roommate', 'roommates'], true)) class="accent-primary w-4 h-4" name="intent" type="radio" value="roommates">
                    <span class="font-label-md text-label-md text-on-surface">Roommate</span>
                </label>
            </div>
        </div>

        <!-- Select Location (Multi-Zone Selector) -->
        <div class="flex flex-col gap-1.5">
            <div class="flex items-center justify-between">
                <label class="font-label-md text-label-md text-on-surface">Select Location / এলাকা</label>
                <button type="button" id="toggleAllAreasBtn" class="font-label-sm text-[11px] text-primary cursor-pointer hover:underline">Select All</button>
            </div>
            <div class="p-2.5 rounded-xl bg-surface-container-low border border-outline-variant/60 max-h-36 overflow-y-auto space-y-1.5">
                @foreach($areas as $area)
                    <label class="flex items-center justify-between cursor-pointer px-1 py-0.5 rounded hover:bg-surface-container">
                        <span class="flex items-center gap-2 font-body-sm text-body-sm text-on-surface">
                            <input @checked(in_array($area->slug, $criteria->areaSlugs, true))
                                   class="area-checkbox accent-primary rounded w-3.5 h-3.5"
                                   name="areas[]"
                                   type="checkbox"
                                   value="{{ $area->slug }}">
                            <span>{{ $area->name_en }}{{ $area->district && $area->district->slug !== 'dhaka-district' ? ' ('.$area->district->name_en.')' : '' }}</span>
                        </span>
                        <span class="font-label-sm text-[11px] text-on-surface-variant">{{ $area->properties_count ?? 0 }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <!-- Property Category Dropdown -->
        <div class="flex flex-col gap-1">
            <label for="propertyCategorySelect" class="font-label-md text-label-md text-on-surface">Property Category</label>
            <div class="relative">
                <select class="w-full h-11 px-3 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface border border-outline-variant/60 focus:border-primary outline-none cursor-pointer appearance-none"
                        id="propertyCategorySelect"
                        name="category">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->slug }}" @selected($selectedCategory === $cat->slug)>{{ $cat->name_en }}</option>
                    @endforeach
                </select>
                <span class="material-symbols-outlined absolute right-3 top-3 pointer-events-none text-on-surface-variant text-[20px]">expand_more</span>
            </div>
        </div>

        <!-- Size (Sqft) Dual Inputs -->
        <div class="flex flex-col gap-1">
            <label class="font-label-md text-label-md text-on-surface">Size (Sqft)</label>
            <div class="grid grid-cols-2 gap-2">
                <input class="h-10 px-3 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface border border-outline-variant/60 focus:border-primary outline-none"
                       id="minSqft" name="min_size" placeholder="Min Sqft" type="number" min="0" value="{{ $criteria->minSize !== null ? (int) $criteria->minSize : '' }}">
                <input class="h-10 px-3 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface border border-outline-variant/60 focus:border-primary outline-none"
                       id="maxSqft" name="max_size" placeholder="Max Sqft" type="number" min="0" value="{{ $criteria->maxSize !== null ? (int) $criteria->maxSize : '' }}">
            </div>
        </div>

        <!-- Min No. of Bed Buttons -->
        <div class="flex flex-col gap-1">
            <label class="font-label-md text-label-md text-on-surface">Min No. of Bed</label>
            <div class="grid grid-cols-5 gap-1.5" id="bedSelectorGroup">
                @foreach(['' => 'Any', '2' => '2+', '3' => '3+', '4' => '4+', '5' => '5+'] as $bedVal => $bedLabel)
                    @php
                        $isBedActive = ($bedVal === '' && $criteria->minBeds === null) || ((string) $criteria->minBeds === $bedVal);
                    @endphp
                    <button
                        data-beds="{{ $bedVal }}"
                        class="bed-btn h-9 rounded-lg font-label-md text-label-md transition-all {{ $isBedActive ? 'bg-primary text-on-primary font-bold shadow-sm' : 'bg-surface-container-low text-on-surface border border-outline-variant/40 hover:bg-surface-container' }}"
                        type="button">{{ $bedLabel }}</button>
                @endforeach
            </div>
        </div>

        <!-- Price Range (Dynamic based on Buy vs Rent) -->
        <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between">
                <label class="font-label-md text-label-md text-on-surface" id="priceLabel">
                    {{ $isMonthly ? 'Monthly Rent (৳/মাস)' : 'Price Range (BDT)' }}
                </label>
                <span class="font-label-sm text-[11px] text-primary-container font-semibold" id="priceSubtext">
                    {{ $isMonthly ? '৳১৫,০০০ - ৳১,৫০,০০০' : '৳৫০ লাখ - ৳৫ কোটি' }}
                </span>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input class="h-10 px-3 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface border border-outline-variant/60 focus:border-primary outline-none"
                       id="minPriceInput" name="min_price" type="text"
                       placeholder="{{ $isMonthly ? '৳ 15,000' : '৳ 50 Lac' }}"
                       value="{{ $criteria->minPrice ?? '' }}">
                <input class="h-10 px-3 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface border border-outline-variant/60 focus:border-primary outline-none"
                       id="maxPriceInput" name="max_price" type="text"
                       placeholder="{{ $isMonthly ? '৳ 1,50,000' : '৳ 5.00 Cr' }}"
                       value="{{ $criteria->maxPrice ?? '' }}">
            </div>
        </div>

        <!-- Posted By -->
        <div class="flex flex-col gap-1.5 pt-1">
            <label class="font-label-md text-label-md text-on-surface">Posted By / বিজ্ঞাপনদাতা</label>
            <div class="flex flex-col gap-1.5">
                <label class="flex items-center gap-2 cursor-pointer font-body-sm text-body-sm text-on-surface">
                    <input @checked(in_array('developer', $criteria->postedBy, true)) name="posted_by[]" value="developer" class="accent-primary rounded w-4 h-4" type="checkbox">
                    <span>Company / Developer (কোম্পানি)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer font-body-sm text-body-sm text-on-surface">
                    <input @checked(in_array('individual', $criteria->postedBy, true)) name="posted_by[]" value="individual" class="accent-primary rounded w-4 h-4" type="checkbox">
                    <span>Individual / Direct Owner (মালিক)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer font-body-sm text-body-sm text-on-surface">
                    <input @checked(in_array('agent', $criteria->postedBy, true)) name="posted_by[]" value="agent" class="accent-primary rounded w-4 h-4" type="checkbox">
                    <span>Verified Agent / Broker (ব্রোকার)</span>
                </label>
            </div>
        </div>

        <!-- Construction Status Dropdown -->
        <div class="flex flex-col gap-1">
            <label for="constructionStatusSelect" class="font-label-md text-label-md text-on-surface">Construction Status</label>
            <div class="relative">
                <select class="w-full h-11 px-3 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface border border-outline-variant/60 focus:border-primary outline-none cursor-pointer appearance-none font-medium"
                        id="constructionStatusSelect"
                        name="construction_status">
                    <option value="any" @selected($criteria->constructionStatus === null)>✓ Any Construction Status</option>
                    <option value="ready" @selected($criteria->constructionStatus === 'ready')>Ready (রেডি টু মুভ)</option>
                    <option value="under_construction" @selected($criteria->constructionStatus === 'under_construction')>Under Construction (নির্মাণাধীন)</option>
                    <option value="under_development" @selected($criteria->constructionStatus === 'under_development')>Under Development</option>
                    <option value="almost_ready" @selected($criteria->constructionStatus === 'almost_ready')>Almost Ready (প্রায় প্রস্তুত)</option>
                    <option value="upcoming" @selected($criteria->constructionStatus === 'upcoming')>Upcoming Launch</option>
                    <option value="used" @selected($criteria->constructionStatus === 'used')>Used / Pre-owned</option>
                </select>
                <span class="material-symbols-outlined absolute right-3 top-3 pointer-events-none text-on-surface-variant text-[20px]">arrow_drop_down</span>
            </div>
        </div>

        <!-- Amenities & Verification -->
        <div class="flex flex-col gap-1.5 pt-1">
            <label class="font-label-sm text-[12px] uppercase text-on-surface-variant font-bold tracking-wider">Features &amp; Approvals</label>
            <label class="flex items-center gap-2 cursor-pointer text-[12px] text-primary font-semibold pb-1">
                <input @checked($criteria->verifiedOnly) name="verified_only" value="1" class="accent-primary rounded w-3.5 h-3.5" type="checkbox">
                <span>Verified Listings Only (ভেরিফাইড)</span>
            </label>
            <div class="grid grid-cols-2 gap-1.5 text-body-sm">
                <label class="flex items-center gap-1.5 cursor-pointer text-[12px] text-on-surface">
                    <input @checked(in_array('parking', $criteria->amenities, true)) name="amenities[]" value="parking" class="accent-primary rounded w-3.5 h-3.5" type="checkbox">
                    <span>Dedicated Parking</span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer text-[12px] text-on-surface">
                    <input @checked(in_array('lift', $criteria->amenities, true)) name="amenities[]" value="lift" class="accent-primary rounded w-3.5 h-3.5" type="checkbox">
                    <span>Lift (Elevator)</span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer text-[12px] text-on-surface">
                    <input @checked(in_array('rajuk', $criteria->amenities, true)) name="amenities[]" value="rajuk" class="accent-primary rounded w-3.5 h-3.5" type="checkbox">
                    <span>RAJUK Approved</span>
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer text-[12px] text-on-surface">
                    <input @checked(in_array('generator', $criteria->amenities, true)) name="amenities[]" value="generator" class="accent-primary rounded w-3.5 h-3.5" type="checkbox">
                    <span>100% Generator</span>
                </label>
            </div>
        </div>

        <!-- CTA Submit Button -->
        <div class="pt-space-xs">
            <button class="w-full h-12 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-headline-sm text-[16px] font-bold flex items-center justify-center gap-2 transition-all shadow-[0_4px_16px_rgba(0,168,89,0.3)] cursor-pointer active:scale-[0.99]" id="applyFiltersBtn" type="submit">
                <span class="material-symbols-outlined text-[20px]">filter_alt</span>
                <span id="applyCountText">ফিল্টার অ্যাপ্লাই করুন ({{ $bnTotal }})</span>
            </button>
        </div>
    </form>

    <!-- Fast Escrow Banner Card in Sidebar -->
    <div class="mt-space-md p-space-sm bg-surface-container rounded-xl flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-surface-container-lowest flex items-center justify-center text-primary-container shrink-0">
            <span class="material-symbols-outlined text-[20px]">security</span>
        </div>
        <div>
            <div class="font-label-md text-label-md text-on-surface font-bold">100% বায়ানামা প্রটেকশন</div>
            <p class="font-body-sm text-[11px] text-on-surface-variant leading-tight">findmyproperties.xyz সেন্ট্রাল ব্যাংকিং এসক্রো চুক্তির আওতাভুক্ত</p>
        </div>
    </div>
</aside>
