@php
    $isEdit = isset($property);
    $existingAttrs = $isEdit ? $property->attributes->pluck('attribute_value', 'attribute_key')->all() : [];
    $existingMedia = $isEdit ? $property->media : collect();
    $amenityKeys = [
        'generator_backup' => 'Full Generator Backup',
        'lift' => 'High-Speed Elevator / Lift',
        'cctv' => '24/7 CCTV Security',
        'intercom' => 'Intercom & Reception',
        'titas_gas' => 'Titas / Piped Gas',
        'parking' => 'Dedicated Basement Parking',
        'rooftop_garden' => 'Rooftop Garden / Lounge',
        'fitness_gym' => 'Fitness Center / Gym',
    ];
    $defaultArea = $areas->first();
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6"
     x-data="{
        lat: @js(old('latitude', $isEdit ? $property->latitude : ($defaultArea?->latitude ?? '23.7925'))),
        lng: @js(old('longitude', $isEdit ? $property->longitude : ($defaultArea?->longitude ?? '90.4078'))),
        primaryPreview: null,
        galleryPreviews: [],
        floorPlanPreview: null,
        syncAreaCoords(selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            if (opt && opt.dataset.lat && opt.dataset.lng) {
                this.lat = opt.dataset.lat;
                this.lng = opt.dataset.lng;
            }
        },
        previewSingle(event, target) {
            const file = event.target.files[0];
            if (!file) { this[target] = null; return; }
            if (file.type.startsWith('image/')) {
                this[target] = URL.createObjectURL(file);
            } else {
                this[target] = 'pdf:' + file.name;
            }
        },
        previewGallery(event) {
            this.galleryPreviews = Array.from(event.target.files || [])
                .filter(f => f.type.startsWith('image/'))
                .map(f => ({ name: f.name, url: URL.createObjectURL(f) }));
        }
     }">
    <div class="lg:col-span-8 space-y-6">
        {{-- Core Details --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-4">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Property Identity & Pricing</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Category *</label>
                    <select name="category_id" required class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $isEdit ? $property->category_id : '') === $category->id)>
                                {{ $category->name_en }} ({{ ucfirst($category->group_type) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Transaction Intent *</label>
                    <select name="intent" required class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                        @foreach(['sell' => 'For Sale', 'rent' => 'For Rent', 'lease' => 'Commercial Lease'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('intent', $isEdit ? $property->intent : 'sell') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Listing Title (English) *</label>
                    <input name="title" type="text" required value="{{ old('title', $isEdit ? $property->title : '') }}" placeholder="e.g. 2,200 Sqft South-Facing Apartment in Dhanmondi Road 9/A" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Listing Title (Bengali / বাংলা — Optional)</label>
                    <input name="title_bn" type="text" value="{{ old('title_bn', $isEdit ? $property->title_bn : '') }}" placeholder="ধানমন্ডি রোড ৯/এ-তে ২২০০ স্কয়ারফুট রেডি ফ্ল্যাট" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-[#00A859] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Asking Price (BDT) *</label>
                    <input name="asking_price" type="number" min="0" required value="{{ old('asking_price', $isEdit ? $property->asking_price : '') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums focus:border-[#00A859] focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Size Value *</label>
                        <input name="size_value" type="number" step="0.01" min="0.01" required value="{{ old('size_value', $isEdit ? $property->size_value : '') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm tabular-nums focus:border-[#00A859] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Unit *</label>
                        <select name="size_unit" required class="w-full h-10 rounded-lg border border-slate-300 bg-white px-2.5 text-sm focus:border-[#00A859] focus:outline-none">
                            @foreach(['sqft', 'katha', 'decimal', 'bigha', 'acre'] as $unit)
                                <option value="{{ $unit }}" @selected(old('size_unit', $isEdit ? $property->size_unit : 'sqft') === $unit)>{{ strtoupper($unit) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Description (English)</label>
                    <textarea name="description" rows="4" placeholder="Detailed property overview, architectural highlights, nearby landmarks..." class="w-full rounded-lg border border-slate-300 bg-white p-3 text-sm focus:border-[#00A859] focus:outline-none">{{ old('description', $isEdit ? $property->description : '') }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Description (Bengali / বাংলা — Optional)</label>
                    <textarea name="description_bn" rows="3" placeholder="প্রপার্টির বিস্তারিত বিবরণ বাংলায়..." class="w-full rounded-lg border border-slate-300 bg-white p-3 text-sm focus:border-[#00A859] focus:outline-none">{{ old('description_bn', $isEdit ? $property->description_bn : '') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Architecture & Specs (100% Parity with Property Detail Page) --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-4">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Specifications &amp; Architectural Overview</h2>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bedrooms</label>
                    <input name="bedrooms" type="number" min="0" value="{{ old('bedrooms', $isEdit ? $property->bedrooms : '') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bathrooms</label>
                    <input name="bathrooms" type="number" min="0" value="{{ old('bathrooms', $isEdit ? $property->bathrooms : '') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Balconies</label>
                    <input name="balconies" type="number" min="0" value="{{ old('balconies', $isEdit ? $property->balconies : '') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Floor Level (e.g. 11)</label>
                    <input name="floor_number" type="number" min="-5" value="{{ old('floor_number', $isEdit ? $property->floor_number : '') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Total Floors (e.g. 18)</label>
                    <input name="total_floors" type="number" min="1" value="{{ old('total_floors', $isEdit ? $property->total_floors : '') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Parking (Car Bays)</label>
                    <input name="parking_spaces" type="number" min="0" value="{{ old('parking_spaces', $isEdit ? $property->parking_spaces : '') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Facing</label>
                    <select name="facing" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        <option value="">Select</option>
                        @foreach(['south', 'north', 'east', 'west', 'south_east', 'south_west', 'north_east', 'north_west'] as $dir)
                            <option value="{{ $dir }}" @selected(old('facing', $isEdit ? $property->facing : '') === $dir)>{{ ucwords(str_replace('_', '-', $dir)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Handover Status</label>
                    <select name="construction_status" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        <option value="">Select</option>
                        @foreach(['ready' => 'Ready', 'under_construction' => 'Under Construction', 'upcoming' => 'Upcoming'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('construction_status', $isEdit ? $property->construction_status : 'ready') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Furnishing</label>
                    <select name="furnishing_status" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        <option value="">Select</option>
                        @foreach(['unfurnished' => 'Unfurnished', 'semi_furnished' => 'Semi-Furnished', 'furnished' => 'Furnished'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('furnishing_status', $isEdit ? $property->furnishing_status : 'unfurnished') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Service Charge (BDT)</label>
                    <input name="service_charge" type="number" min="0" value="{{ old('service_charge', $isEdit ? $property->service_charge : '') }}" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Amenities &amp; Building Features</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($amenityKeys as $key => $label)
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $label }}</label>
                            <input name="attributes[{{ $key }}]" type="text" value="{{ old("attributes.{$key}", $existingAttrs[$key] ?? '') }}" placeholder="e.g. Available / 24-Hour Backup" class="w-full h-9 rounded-lg border border-slate-200 bg-slate-50/70 px-3 text-xs focus:bg-white focus:border-[#00A859] focus:outline-none">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Visual Media: Primary Cover, Multiple Gallery, Floor Plan & Video --}}
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-5">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Photos, Floor Plan &amp; Video Tour</h2>

            @if($isEdit && $existingMedia->isNotEmpty())
                <div>
                    <div class="text-xs font-semibold text-slate-600 mb-2">Current Uploaded Media ({{ $existingMedia->count() }})</div>
                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-2.5">
                        @foreach($existingMedia as $media)
                            <div class="relative rounded-lg overflow-hidden border border-slate-200 aspect-video bg-slate-100">
                                @if($media->media_type === 'video')
                                    <div class="w-full h-full flex items-center justify-center text-[11px] font-semibold text-slate-600">Video Link</div>
                                @else
                                    <img src="{{ $media->thumbnail_path ?: $media->path }}" alt="{{ $media->caption }}" class="w-full h-full object-cover">
                                @endif
                                <span class="absolute top-1 left-1 px-1.5 py-0.5 rounded text-[9px] font-bold uppercase {{ $media->is_primary ? 'bg-[#00A859] text-white' : 'bg-slate-900/70 text-white' }}">
                                    {{ $media->is_primary ? 'Cover' : str_replace('_', ' ', $media->media_type) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Primary Cover Photo --}}
                <div class="rounded-xl border border-dashed border-slate-300 p-4 bg-slate-50/60 space-y-2">
                    <label class="block text-xs font-bold text-[#191C1E]">Primary Cover Photo (Main Image)</label>
                    <input name="primary_photo" type="file" accept="image/jpeg,image/png,image/webp"
                           @change="previewSingle($event, 'primaryPreview')"
                           class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-[#006D38] hover:file:bg-emerald-100">
                    <template x-if="primaryPreview && !primaryPreview.startsWith('pdf:')">
                        <img :src="primaryPreview" alt="Cover preview" class="mt-2 w-full h-32 object-cover rounded-lg border border-slate-200">
                    </template>
                </div>

                {{-- Floor Plan Image --}}
                <div class="rounded-xl border border-dashed border-slate-300 p-4 bg-slate-50/60 space-y-2">
                    <label class="block text-xs font-bold text-[#191C1E]">Floor Plan (Image / PDF)</label>
                    <input name="floor_plan" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"
                           @change="previewSingle($event, 'floorPlanPreview')"
                           class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-50 file:text-amber-800 hover:file:bg-amber-100">
                    <template x-if="floorPlanPreview && !floorPlanPreview.startsWith('pdf:')">
                        <img :src="floorPlanPreview" alt="Floor plan preview" class="mt-2 w-full h-32 object-cover rounded-lg border border-slate-200">
                    </template>
                    <template x-if="floorPlanPreview && floorPlanPreview.startsWith('pdf:')">
                        <div class="mt-2 text-xs font-semibold text-slate-700" x-text="floorPlanPreview.replace('pdf:', 'Selected PDF: ')"></div>
                    </template>
                </div>
            </div>

            {{-- Multiple Gallery Photos --}}
            <div class="rounded-xl border border-dashed border-slate-300 p-4 bg-slate-50/60 space-y-2">
                <label class="block text-xs font-bold text-[#191C1E]">Additional Gallery Photos (Select Multiple — Max 10)</label>
                <input name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
                       @change="previewGallery($event)"
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-[#006D38] hover:file:bg-emerald-100">
                <div x-show="galleryPreviews.length > 0" class="grid grid-cols-3 sm:grid-cols-5 gap-2 pt-2" style="display:none;">
                    <template x-for="(img, idx) in galleryPreviews" :key="idx">
                        <div class="relative rounded-lg overflow-hidden border border-slate-200 aspect-video bg-white">
                            <img :src="img.url" :alt="img.name" class="w-full h-full object-cover">
                        </div>
                    </template>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Video Tour URL (YouTube / Vimeo — Optional)</label>
                    <input name="video_url" type="url" value="{{ old('video_url') }}" placeholder="https://www.youtube.com/watch?v=..." class="w-full h-9 rounded-lg border border-slate-300 px-3 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Or External Photo URL</label>
                    <input name="media_url" type="url" value="{{ old('media_url') }}" placeholder="https://..." class="w-full h-9 rounded-lg border border-slate-300 px-3 text-xs">
                </div>
            </div>
        </div>
    </div>

    {{-- Location, Coordinates & Publishing Sidebar --}}
    <div class="lg:col-span-4 space-y-6">
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-4">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Location &amp; Map Coordinates</h2>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Area / Thana *</label>
                <select name="area_id" required @change="syncAreaCoords($event.target)" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                    @foreach($areas as $area)
                        <option value="{{ $area->id }}"
                                data-lat="{{ $area->latitude ?? '23.7925' }}"
                                data-lng="{{ $area->longitude ?? '90.4078' }}"
                                @selected(old('area_id', $isEdit ? $property->area_id : '') === $area->id)>
                            {{ $area->name_en }} ({{ $area->district?->name_en }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Locality / Block</label>
                <select name="locality_id" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                    <option value="">Optional</option>
                    @foreach($localities as $locality)
                        <option value="{{ $locality->id }}" @selected(old('locality_id', $isEdit ? $property->locality_id : '') === $locality->id)>
                            {{ $locality->name_en }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">House No.</label>
                    <input name="house_no" type="text" value="{{ old('house_no', $isEdit ? $property->location?->house_no : '') }}" placeholder="11" class="w-full h-9 rounded-lg border border-slate-300 px-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Road No.</label>
                    <input name="road_no" type="text" value="{{ old('road_no', $isEdit ? $property->location?->road_no : '') }}" placeholder="3A" class="w-full h-9 rounded-lg border border-slate-300 px-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Block / Sector</label>
                    <input name="block_sector" type="text" value="{{ old('block_sector', $isEdit ? $property->location?->block_sector : '') }}" placeholder="Sec 15" class="w-full h-9 rounded-lg border border-slate-300 px-2.5 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Full Street Address</label>
                <textarea name="address" rows="2" class="w-full rounded-lg border border-slate-300 p-2.5 text-xs">{{ old('address', $isEdit ? $property->address : '') }}</textarea>
            </div>

            <div class="pt-2 border-t border-slate-100 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-[#191C1E]">GPS Coordinates (PostGIS Map)</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Latitude</label>
                        <input name="latitude" type="number" step="0.000001" x-model="lat" placeholder="23.7925" class="w-full h-9 rounded-lg border border-slate-300 px-2.5 text-xs tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Longitude</label>
                        <input name="longitude" type="number" step="0.000001" x-model="lng" placeholder="90.4078" class="w-full h-9 rounded-lg border border-slate-300 px-2.5 text-xs tabular-nums">
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-3">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Verification &amp; Flags</h2>
            <div class="space-y-2 text-xs">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="negotiable" value="1" @checked(old('negotiable', $isEdit ? $property->negotiable : false)) class="rounded border-slate-300 text-[#00A859]">
                    <span>Price is Negotiable</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_direct_owner" value="1" @checked(old('is_direct_owner', $isEdit ? $property->is_direct_owner : false)) class="rounded border-slate-300 text-[#00A859]">
                    <span>Direct Owner Listing</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_rajuk_approved" value="1" @checked(old('is_rajuk_approved', $isEdit ? $property->is_rajuk_approved : false)) class="rounded border-slate-300 text-[#00A859]">
                    <span>RAJUK / CDA Approved Plan</span>
                </label>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200/90 bg-white p-5 shadow-2xs space-y-3">
            <h2 class="font-display text-base font-bold text-[#191C1E]">Publishing Action</h2>
            <select name="submission_action" class="w-full h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                <option value="pending_review">Submit for Verification</option>
                @if($organization->verification_status === 'verified' && $member->hasPermission('listings.publish'))
                    <option value="published" @selected($isEdit && $property->status === 'published')>Publish Directly (Verified Org)</option>
                @endif
                <option value="draft" @selected($isEdit && $property->status === 'draft')>Save as Draft</option>
            </select>

            <button type="submit" class="w-full h-11 rounded-lg bg-[#00A859] hover:bg-[#006D38] text-white font-semibold text-sm shadow-xs transition-all active:scale-[0.98]">
                {{ $isEdit ? 'Save Property Changes' : 'Create Property Listing' }}
            </button>
        </div>
    </div>
</div>
