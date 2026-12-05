@props([
    'property',
])

@php
    use App\Modules\Marketplace\Support\PriceFormatter;

    $allMedia = $property->media;
    $photos = $allMedia->whereIn('media_type', ['photo', 'image'])->values();
    $floorPlans = $allMedia->where('media_type', 'floor_plan')->values();

    if ($photos->isEmpty()) {
        $photos = collect([(object) [
            'path' => PriceFormatter::primaryImageUrl($property, false),
            'caption' => $property->title,
        ]]);
    }

    $photoUrls = $photos->map(fn ($m) => [
        'url' => str_starts_with((string) $m->path, 'http') || str_starts_with((string) $m->path, '/')
            ? (string) $m->path
            : asset('storage/'.ltrim((string) $m->path, '/')),
        'caption' => $m->caption ?: $property->title,
    ])->values()->all();

    $floorPlanUrls = $floorPlans->map(fn ($m) => [
        'url' => str_starts_with((string) $m->path, 'http') || str_starts_with((string) $m->path, '/')
            ? (string) $m->path
            : asset('storage/'.ltrim((string) $m->path, '/')),
        'caption' => $m->caption ?: 'Floor Plan Layout',
    ])->values()->all();
@endphp

<div x-data="{
        tab: 'photos',
        activeIndex: 0,
        lightboxOpen: false,
        photos: @js($photoUrls),
        floorPlans: @js($floorPlanUrls),
        get currentList() {
            return this.tab === 'floor_plan' && this.floorPlans.length ? this.floorPlans : this.photos;
        },
        get activeItem() {
            return this.currentList[this.activeIndex] || this.photos[0];
        },
        switchTab(newTab) {
            this.tab = newTab;
            this.activeIndex = 0;
        }
    }"
    class="bg-surface-container-lowest rounded-2xl overflow-hidden border border-outline-variant/40 shadow-[0_4px_24px_-4px_rgba(25,28,30,0.06)]">
    <!-- Main Image Viewport -->
    <div class="relative aspect-[16/10] w-full bg-surface-container overflow-hidden group">
        <img :src="activeItem.url"
             :alt="activeItem.caption"
             decoding="async"
             fetchpriority="high"
             onerror="this.onerror=null;this.src='/images/property-fallback.svg';"
             @click="lightboxOpen = true"
             class="w-full h-full object-cover cursor-zoom-in group-hover:scale-[1.02] transition-transform duration-500">

        <!-- Top Status Pills -->
        <div class="absolute top-4 left-4 flex flex-wrap gap-2">
            @if($property->verification_status === 'verified')
                <span class="px-3 py-1 rounded-full bg-[#007A40] text-on-primary font-label-sm text-[11px] font-bold flex items-center gap-1 shadow-md">
                    <span class="material-symbols-outlined text-[15px]">verified</span>
                    <span>VERIFIED DEED</span>
                </span>
            @endif
            @if($property->is_direct_owner)
                <span class="px-3 py-1 rounded-full bg-surface-container-lowest/95 backdrop-blur text-primary font-label-sm text-[11px] font-bold shadow-sm">
                    DIRECT OWNER
                </span>
            @endif
            @if($property->is_sponsored)
                <span class="px-3 py-1 rounded-full bg-secondary-container text-on-secondary-fixed font-label-sm text-[11px] font-bold flex items-center gap-1 shadow-sm">
                    <span class="material-symbols-outlined text-[14px]">bolt</span>
                    <span>SPONSORED</span>
                </span>
            @elseif($property->is_featured)
                <span class="px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-[11px] font-bold shadow-sm">
                    FEATURED
                </span>
            @endif
            @if($property->is_rajuk_approved)
                <span class="px-3 py-1 rounded-full bg-on-surface/80 backdrop-blur text-surface-container-lowest font-label-sm text-[11px] font-semibold">
                    RAJUK APPROVED
                </span>
            @endif
        </div>

        <!-- Gallery Switch Tabs -->
        <div class="absolute bottom-4 left-4 flex items-center gap-1.5 bg-on-surface/75 backdrop-blur-md p-1 rounded-full">
            <button type="button"
                    @click="switchTab('photos')"
                    :class="tab === 'photos' ? 'bg-primary-container text-on-primary' : 'text-surface-container-lowest hover:bg-white/10'"
                    class="px-3 py-1 rounded-full font-label-sm text-[11px] font-bold flex items-center gap-1 transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[15px]">photo_library</span>
                <span>Photos (<span x-text="photos.length"></span>)</span>
            </button>
            <template x-if="floorPlans.length > 0">
                <button type="button"
                        @click="switchTab('floor_plan')"
                        :class="tab === 'floor_plan' ? 'bg-primary-container text-on-primary' : 'text-surface-container-lowest hover:bg-white/10'"
                        class="px-3 py-1 rounded-full font-label-sm text-[11px] font-bold flex items-center gap-1 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">floor</span>
                    <span>Floor Plan (<span x-text="floorPlans.length"></span>)</span>
                </button>
            </template>
        </div>

        <button type="button"
                @click="lightboxOpen = true"
                aria-label="Open fullscreen gallery"
                class="absolute bottom-4 right-4 px-3 py-1.5 rounded-full bg-surface-container-lowest/90 backdrop-blur text-on-surface font-label-sm text-[11px] font-bold flex items-center gap-1 shadow-sm hover:bg-surface-container-lowest cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">fullscreen</span>
            <span>Expand</span>
        </button>
    </div>

    <!-- Thumbnail Strip -->
    <div x-show="currentList.length > 1" class="p-3 bg-surface-container-low flex items-center gap-2 overflow-x-auto">
        <template x-for="(item, idx) in currentList" :key="idx">
            <button type="button"
                    @click="activeIndex = idx"
                    :class="activeIndex === idx ? 'ring-2 ring-primary-container opacity-100' : 'opacity-70 hover:opacity-100'"
                    class="w-20 h-14 rounded-xl overflow-hidden shrink-0 transition-all cursor-pointer">
                <img :src="item.url" :alt="item.caption" class="w-full h-full object-cover">
            </button>
        </template>
    </div>

    <!-- Lightbox Modal -->
    <div x-show="lightboxOpen"
         x-cloak
         @keydown.escape.window="lightboxOpen = false"
         class="fixed inset-0 z-50 bg-on-surface/90 backdrop-blur-md flex items-center justify-center p-4">
        <button type="button" @click="lightboxOpen = false" aria-label="Close Gallery"
                class="absolute top-6 right-6 w-11 h-11 rounded-full bg-surface-container-lowest text-on-surface flex items-center justify-center shadow-lg cursor-pointer">
            <span class="material-symbols-outlined text-[24px]">close</span>
        </button>
        <div class="max-w-5xl w-full flex flex-col items-center gap-3">
            <img :src="activeItem.url" :alt="activeItem.caption" class="max-h-[80vh] w-auto rounded-2xl shadow-2xl object-contain">
            <p class="font-body-sm text-surface-container-lowest" x-text="activeItem.caption"></p>
        </div>
    </div>
</div>
