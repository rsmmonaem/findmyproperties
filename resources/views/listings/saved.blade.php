@extends('layouts.app')

@section('title', 'Saved Properties Shortlist | findmyproperties.xyz')
@section('meta_description', 'Review your saved verified properties on FindMyProperties.xyz.')

@section('content')
<x-layout.header variant="explorer" active-nav="buy" :saved-count="$savedCount" />

<main class="w-full pt-20 bg-surface">
    <div class="max-w-[1440px] mx-auto px-gutter-mobile md:px-margin py-space-xl">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-md mb-space-lg">
            <div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface font-bold">Saved Properties Shortlist</h1>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
                    আপনার সংরক্ষিত {{ number_format($savedCount) }} টি ভেরিফাইড প্রপার্টি
                </p>
            </div>
            <a href="{{ route('listings.index') }}" class="h-10 px-4 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-md text-label-md font-bold inline-flex items-center gap-1.5 transition-all">
                <span class="material-symbols-outlined text-[18px]">search</span>
                <span>Explore More Properties</span>
            </a>
        </div>

        @if($savedRecords->isEmpty())
            <div class="bg-surface-container-lowest rounded-2xl p-space-xl text-center border border-outline-variant/40 shadow-sm">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-surface-container flex items-center justify-center text-outline mb-space-md">
                    <span class="material-symbols-outlined text-[28px]">favorite_border</span>
                </div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">No Saved Properties Yet</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Tap the heart or bookmark icon on any listing to save it here.</p>
                <a href="{{ route('listings.index') }}" class="inline-flex items-center gap-1.5 mt-space-md px-5 py-2.5 rounded-xl bg-primary-container text-on-primary font-label-md text-label-md font-bold">
                    Browse Verified Listings
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-lg">
                @foreach($savedRecords as $record)
                    @if($record->property)
                        <x-marketplace.property-card
                            :property="$record->property"
                            variant="explorer"
                            :is-saved="true" />
                    @endif
                @endforeach
            </div>

            @if($savedRecords->hasPages())
                <div class="mt-space-lg">
                    {{ $savedRecords->links() }}
                </div>
            @endif
        @endif
    </div>
</main>

<x-layout.footer variant="explorer" />
@endsection

@push('scripts')
<x-marketplace.save-script />
@endpush
