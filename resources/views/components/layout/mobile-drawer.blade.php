@props([
    'variant' => 'home',
    'activeNav' => 'buy',
    'savedCount' => 0,
    'navLinks' => [],
    'saleMenu' => [],
    'rentMenu' => [],
    'crmUrl' => '#',
    'savedUrl' => '#',
])

<div
    class="hidden lg:hidden bg-surface-container-lowest border-t border-surface-container px-gutter-mobile py-4 shadow-lg max-h-[80vh] overflow-y-auto"
    :class="mobileMenuOpen ? '!block lg:!hidden' : 'hidden lg:hidden'"
    id="mobileMenu"
    @keydown.escape.window="mobileMenuOpen = false">
    <div class="flex flex-col gap-2" x-data="{ openCat: null }">
        @foreach($navLinks as $link)
            @if(!empty($link['mega']))
                @php $menuData = $link['mega'] === 'sale' ? $saleMenu : $rentMenu; $menuIntent = $link['mega'] === 'sale' ? 'buy' : 'rent'; @endphp
                <div>
                    <button type="button"
                            @click="openCat = openCat === '{{ $link['key'] }}' ? null : '{{ $link['key'] }}'"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-xl font-label-md text-label-md {{ $activeNav === $link['key'] ? 'bg-primary-container text-on-primary' : 'text-on-surface-variant hover:bg-surface-container' }}">
                        <span>{{ $link['label'] }}</span>
                        <span class="material-symbols-outlined text-[18px]" x-text="openCat === '{{ $link['key'] }}' ? 'expand_less' : 'expand_more'">expand_more</span>
                    </button>
                    <div x-show="openCat === '{{ $link['key'] }}'" x-transition class="pl-3 pr-2 py-2 space-y-2 bg-surface-container-low rounded-xl mt-1" style="display:none;">
                        @foreach($menuData as $groupTitle => $items)
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-primary mb-1">{{ $groupTitle }}</div>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($items as $item)
                                        <a href="{{ route('listings.index', ['intent' => $menuIntent, 'category' => $item['slug']]) }}"
                                           class="px-2.5 py-1 rounded-lg bg-white text-[12px] text-on-surface-variant hover:text-primary border border-surface-container">
                                            {{ $item['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <a class="px-3 py-2 rounded-xl font-label-md text-label-md {{ $activeNav === $link['key'] ? 'bg-primary-container text-on-primary' : 'text-on-surface-variant hover:bg-surface-container' }}"
                   href="{{ $link['url'] }}">{{ $link['label'] }}</a>
            @endif
        @endforeach
        <a class="px-3 py-2 rounded-xl font-label-md text-label-md {{ $activeNav === 'requirements' ? 'bg-primary-container text-on-primary' : 'text-on-surface-variant hover:bg-surface-container' }}"
           href="{{ route('requirements.index') }}">Buyer Requirements</a>

        <div class="border-t border-surface-container my-1 pt-2 flex items-center justify-between">
            @if($variant === 'explorer')
                <a class="flex items-center gap-1.5 text-on-surface-variant font-label-md text-label-md" href="{{ $crmUrl }}">
                    <span class="material-symbols-outlined text-[18px]">hub</span>My Portal CRM
                </a>
                <span class="text-xs text-primary font-semibold">Active: {{ ucfirst(auth()->user()?->active_persona ?? 'Buyer') }}</span>
            @else
                <a class="flex items-center gap-1.5 text-on-surface-variant font-label-md text-label-md" href="{{ $savedUrl }}">
                    <span class="material-symbols-outlined text-[18px]">bookmark</span>Saved (<span data-saved-count>{{ $savedCount }}</span>)
                </a>
                <a class="flex items-center gap-1.5 text-on-surface-variant font-label-md text-label-md" href="{{ $crmUrl }}">
                    <span class="material-symbols-outlined text-[18px]">dashboard</span>My Portal CRM
                </a>
            @endif
        </div>
    </div>
</div>
