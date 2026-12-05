@props([
    'areas',
    'categories',
    'verifiedCount' => 0,
])

@php
    $budgetPresetsByTab = [
        'buy' => [
            ['value' => '', 'label' => 'Any Budget'],
            ['value' => '30l-70l', 'label' => '৳30 Lac - ৳70 Lac'],
            ['value' => '70l-1.5c', 'label' => '৳70 Lac - ৳1.5 Cr'],
            ['value' => '1.5c-3.5c', 'label' => '৳1.5 Cr - ৳3.5 Cr'],
            ['value' => '3.5c-7c', 'label' => '৳3.5 Cr - ৳7.0 Cr'],
            ['value' => '7c-15c', 'label' => '৳7.0 Cr - ৳15.0 Cr+'],
        ],
        'rent' => [
            ['value' => '', 'label' => 'Any Monthly Rent'],
            ['value' => '15k-30k', 'label' => '৳15,000 - ৳30,000/mo'],
            ['value' => '30k-60k', 'label' => '৳30,000 - ৳60,000/mo'],
            ['value' => '60k-1.2l', 'label' => '৳60,000 - ৳1.2 Lac/mo'],
            ['value' => '1.2l-3.5l', 'label' => '৳1.2 Lac - ৳3.5 Lac/mo'],
        ],
        'commercial' => [
            ['value' => '', 'label' => 'Any Commercial Budget'],
            ['value' => 'comm-1', 'label' => '৳80,000 - ৳2.5 Lac/mo'],
            ['value' => 'comm-2', 'label' => '৳5 Cr - ৳15 Cr (Purchase)'],
            ['value' => 'comm-3', 'label' => '৳15 Cr - ৳50 Cr+ (Tower)'],
        ],
        'land' => [
            ['value' => '', 'label' => 'Any Plot Budget'],
            ['value' => 'land-1', 'label' => '৳40 Lac - ৳1.2 Cr / Katha'],
            ['value' => 'land-2', 'label' => '৳1.2 Cr - ৳3 Cr / Katha'],
            ['value' => 'land-3', 'label' => '৳3 Cr+ / Katha (Prime)'],
        ],
    ];
@endphp

<div
    x-data="{
        activeTab: 'buy',
        selectedBudget: '',
        budgetMap: @js($budgetPresetsByTab),
        setTab(tab) {
            this.activeTab = tab;
            this.selectedBudget = '';
        }
    }"
    class="bg-surface-container-lowest rounded-2xl shadow-xl p-space-md lg:p-space-lg border border-surface-container">
    <!-- Vertical Header & Guarantee Badges -->
    <div class="flex items-center justify-between pb-space-sm mb-space-sm border-b border-surface-container">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-primary-container"></span>
            <span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface font-bold">Search Filter Console</span>
        </div>
        <div class="flex items-center gap-2 text-on-surface-variant font-label-sm text-label-sm">
            <span class="inline-flex items-center gap-0.5">
                <span class="material-symbols-outlined text-[14px] text-primary-container">check_circle</span>
                <span>Geocoded</span>
            </span>
            <span class="inline-flex items-center gap-0.5">
                <span class="material-symbols-outlined text-[14px] text-primary-container">shield_person</span>
                <span>Escrow Safe</span>
            </span>
        </div>
    </div>

    <!-- Segmented Mode Tabs: Stacked 2x2 Grid -->
    <div class="grid grid-cols-2 gap-1.5 p-1 bg-surface-container-low rounded-xl mb-space-md" id="search-tabs">
        <button @click="setTab('buy')"
                :class="activeTab === 'buy' ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                class="search-tab-btn px-space-sm py-2 rounded-lg font-label-md text-label-md transition-all flex items-center justify-center gap-1.5 cursor-pointer"
                data-tab="buy" type="button">
            <span class="material-symbols-outlined text-[18px]">key</span>
            <span>Buy (ক্রয়)</span>
        </button>
        <button @click="setTab('rent')"
                :class="activeTab === 'rent' ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                class="search-tab-btn px-space-sm py-2 rounded-lg font-label-md text-label-md transition-all flex items-center justify-center gap-1.5 cursor-pointer"
                data-tab="rent" type="button">
            <span class="material-symbols-outlined text-[18px]">home_work</span>
            <span>Rent (ভাড়া)</span>
        </button>
        <button @click="setTab('commercial')"
                :class="activeTab === 'commercial' ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                class="search-tab-btn px-space-sm py-2 rounded-lg font-label-md text-label-md transition-all flex items-center justify-center gap-1.5 cursor-pointer"
                data-tab="commercial" type="button">
            <span class="material-symbols-outlined text-[18px]">domain</span>
            <span>Commercial (বাণিজ্যিক)</span>
        </button>
        <button @click="setTab('land')"
                :class="activeTab === 'land' ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface'"
                class="search-tab-btn px-space-sm py-2 rounded-lg font-label-md text-label-md transition-all flex items-center justify-center gap-1.5 cursor-pointer"
                data-tab="land" type="button">
            <span class="material-symbols-outlined text-[18px]">landscape</span>
            <span>Land / Plot (জমি)</span>
        </button>
    </div>

    <!-- Vertical Form Filter Engine -->
    <form action="{{ route('listings.index') }}" method="GET" class="flex flex-col gap-space-sm">
        <input type="hidden" name="intent" :value="activeTab">

        <!-- Location Dropdown -->
        <div class="flex flex-col gap-1">
            <label for="home-area-select" class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Location / প্রাইম জোন</label>
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-3 text-[20px] text-outline pointer-events-none">location_on</span>
                <select id="home-area-select" name="area" class="w-full h-11 pl-10 pr-8 bg-surface-container-low text-on-surface rounded-xl font-body-md text-body-md focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none transition-all cursor-pointer">
                    <option value="">All Prime Zones (Bangladesh)</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->slug }}">
                            {{ $area->name_en }}{{ $area->district ? ' — '.$area->district->name_en : '' }}
                        </option>
                    @endforeach
                </select>
                <span class="material-symbols-outlined absolute right-3 top-3 text-[20px] text-outline pointer-events-none">expand_more</span>
            </div>
        </div>

        <!-- Property Type Dropdown -->
        <div class="flex flex-col gap-1">
            <label for="home-category-select" class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Property Type / ধরণ</label>
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-3 text-[20px] text-outline pointer-events-none">apartment</span>
                <select id="home-category-select" name="category" class="w-full h-11 pl-10 pr-8 bg-surface-container-low text-on-surface rounded-xl font-body-md text-body-md focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none transition-all cursor-pointer">
                    <option value="">All Property Types</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->slug }}">{{ $category->name_en }}</option>
                    @endforeach
                </select>
                <span class="material-symbols-outlined absolute right-3 top-3 text-[20px] text-outline pointer-events-none">expand_more</span>
            </div>
        </div>

        <!-- 2-Column Split for Budget & Beds -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
            <!-- Budget Range Selector -->
            <div class="flex flex-col gap-1">
                <label for="budget-select" class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Budget Range (বাজেট)</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-3 text-[20px] text-outline pointer-events-none">payments</span>
                    <select x-model="selectedBudget" name="budget" id="budget-select" class="w-full h-11 pl-10 pr-8 bg-surface-container-low text-on-surface rounded-xl font-body-md text-body-md focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none transition-all cursor-pointer">
                        <template x-for="opt in budgetMap[activeTab]" :key="opt.value">
                            <option :value="opt.value" x-text="opt.label"></option>
                        </template>
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-3 text-[20px] text-outline pointer-events-none">expand_more</span>
                </div>
            </div>

            <!-- Beds & Square Footage -->
            <div class="flex flex-col gap-1">
                <label for="home-beds-area-select" class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Beds &amp; Area</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-3 text-[20px] text-outline pointer-events-none">straighten</span>
                    <select id="home-beds-area-select" name="beds_area" class="w-full h-11 pl-10 pr-8 bg-surface-container-low text-on-surface rounded-xl font-body-md text-body-md focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none transition-all cursor-pointer">
                        <option value="any">Any Bed Count</option>
                        <option value="2bed-1200">2 Beds (1000-1400 sqft)</option>
                        <option value="3bed-1800">3 Beds (1600-2400 sqft)</option>
                        <option value="4bed-2600">4 Beds (2500-3800 sqft)</option>
                        <option value="5bed-4000">5+ Beds (Penthouse 4000+)</option>
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-3 text-[20px] text-outline pointer-events-none">expand_more</span>
                </div>
            </div>
        </div>

        <!-- CTA Search Action -->
        <div class="pt-2">
            <button class="w-full h-12 bg-primary-container text-on-primary hover:bg-primary font-label-md text-label-md rounded-xl transition-all shadow-md flex items-center justify-center gap-2 group cursor-pointer active:scale-[0.99]" type="submit">
                <span class="material-symbols-outlined text-[20px] group-hover:scale-110 transition-transform">search</span>
                <span class="truncate">Search {{ number_format($verifiedCount) }} Verified Properties</span>
            </button>
        </div>
    </form>
</div>
