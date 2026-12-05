<?php

namespace App\Modules\SellerCrm\Services;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\ListingStatusHistory;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyLocation;
use App\Models\PropertyMedia;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PropertyManagementService
{
    public function __construct(
        private readonly ImageOptimizationService $imageOptimizer,
    ) {}
    /**
     * Create a seller property listing with location, attributes, media, and status history.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(
        Organization $organization,
        OrganizationMember $member,
        User $actor,
        array $data,
        Request $request
    ): Property {
        return DB::transaction(function () use ($organization, $member, $actor, $data, $request): Property {
            $area = Area::with('upazila.district.division')->findOrFail($data['area_id']);
            $status = $this->resolveInitialStatus($organization, $member, $data['submission_action'] ?? 'pending_review');

            $pricePerSqft = $data['price_per_sqft'] ?? null;
            if ($pricePerSqft === null && ($data['size_unit'] ?? 'sqft') === 'sqft' && (float) $data['size_value'] > 0) {
                $pricePerSqft = round(((float) $data['asking_price']) / (float) $data['size_value'], 2);
            }

            $property = Property::create([
                'reference_code' => $this->generateReferenceCode(),
                'organization_id' => $organization->id,
                'created_by_user_id' => $actor->id,
                'category_id' => $data['category_id'],
                'intent' => $data['intent'],
                'title' => $data['title'],
                'title_bn' => $data['title_bn'] ?? null,
                'slug' => $this->generateUniqueSlug($data['title']),
                'description' => $data['description'] ?? null,
                'description_bn' => $data['description_bn'] ?? null,
                'asking_price' => (int) $data['asking_price'],
                'currency' => 'BDT',
                'negotiable' => (bool) ($data['negotiable'] ?? false),
                'price_per_sqft' => $pricePerSqft,
                'service_charge' => $data['service_charge'] ?? null,
                'size_value' => $data['size_value'],
                'size_unit' => $data['size_unit'],
                'bedrooms' => $data['bedrooms'] ?? null,
                'bathrooms' => $data['bathrooms'] ?? null,
                'balconies' => $data['balconies'] ?? null,
                'floor_number' => $data['floor_number'] ?? null,
                'total_floors' => $data['total_floors'] ?? null,
                'parking_spaces' => $data['parking_spaces'] ?? null,
                'furnishing_status' => $data['furnishing_status'] ?? null,
                'construction_status' => $data['construction_status'] ?? null,
                'facing' => $data['facing'] ?? null,
                'status' => $status,
                'verification_status' => 'pending',
                'is_direct_owner' => (bool) ($data['is_direct_owner'] ?? ($organization->type === 'individual')),
                'is_rajuk_approved' => (bool) ($data['is_rajuk_approved'] ?? false),
                'area_id' => $area->id,
                'locality_id' => $data['locality_id'] ?? null,
                'address' => $data['address'] ?? null,
                'latitude' => $data['latitude'] ?? $area->latitude,
                'longitude' => $data['longitude'] ?? $area->longitude,
                'published_at' => $status === 'published' ? now() : null,
                'expires_at' => $status === 'published' ? now()->addDays(90) : null,
            ]);

            $this->syncLocation($property, $area, $data);
            $this->syncAttributes($property, $data['attributes'] ?? []);
            $this->storeMedia(
                $property,
                $organization,
                $request->file('primary_photo'),
                $request->file('photos', []),
                $request->file('floor_plan'),
                $data['video_url'] ?? null,
                $data['media_url'] ?? null,
                $data['media_caption'] ?? null
            );

            ListingStatusHistory::create([
                'property_id' => $property->id,
                'actor_user_id' => $actor->id,
                'from_status' => null,
                'to_status' => $status,
                'reason' => 'Created from Seller CRM workspace.',
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'organization_id' => $organization->id,
                'action' => 'property.created',
                'auditable_type' => Property::class,
                'auditable_id' => $property->id,
                'new_values' => [
                    'reference_code' => $property->reference_code,
                    'status' => $status,
                    'asking_price' => $property->asking_price,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $property->fresh(['category', 'area', 'location', 'attributes', 'media']);
        });
    }

    /**
     * Update an existing property within its owning organization.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(
        Property $property,
        OrganizationMember $member,
        User $actor,
        array $data,
        Request $request
    ): Property {
        return DB::transaction(function () use ($property, $member, $actor, $data, $request): Property {
            $area = Area::with('upazila.district.division')->findOrFail($data['area_id']);
            $previousStatus = $property->status;
            $newStatus = $previousStatus;

            if (! empty($data['submission_action'])) {
                $newStatus = $this->resolveInitialStatus($property->organization, $member, $data['submission_action']);
            }

            $pricePerSqft = $data['price_per_sqft'] ?? $property->price_per_sqft;
            if ($pricePerSqft === null && ($data['size_unit'] ?? 'sqft') === 'sqft' && (float) $data['size_value'] > 0) {
                $pricePerSqft = round(((float) $data['asking_price']) / (float) $data['size_value'], 2);
            }

            $property->update([
                'category_id' => $data['category_id'],
                'intent' => $data['intent'],
                'title' => $data['title'],
                'title_bn' => $data['title_bn'] ?? null,
                'description' => $data['description'] ?? null,
                'description_bn' => $data['description_bn'] ?? null,
                'asking_price' => (int) $data['asking_price'],
                'negotiable' => (bool) ($data['negotiable'] ?? false),
                'price_per_sqft' => $pricePerSqft,
                'service_charge' => $data['service_charge'] ?? null,
                'size_value' => $data['size_value'],
                'size_unit' => $data['size_unit'],
                'bedrooms' => $data['bedrooms'] ?? null,
                'bathrooms' => $data['bathrooms'] ?? null,
                'balconies' => $data['balconies'] ?? null,
                'floor_number' => $data['floor_number'] ?? null,
                'total_floors' => $data['total_floors'] ?? null,
                'parking_spaces' => $data['parking_spaces'] ?? null,
                'furnishing_status' => $data['furnishing_status'] ?? null,
                'construction_status' => $data['construction_status'] ?? null,
                'facing' => $data['facing'] ?? null,
                'status' => $newStatus,
                'is_direct_owner' => (bool) ($data['is_direct_owner'] ?? $property->is_direct_owner),
                'is_rajuk_approved' => (bool) ($data['is_rajuk_approved'] ?? $property->is_rajuk_approved),
                'area_id' => $area->id,
                'locality_id' => $data['locality_id'] ?? null,
                'address' => $data['address'] ?? null,
                'latitude' => $data['latitude'] ?? $area->latitude,
                'longitude' => $data['longitude'] ?? $area->longitude,
                'published_at' => $newStatus === 'published' ? ($property->published_at ?? now()) : $property->published_at,
            ]);

            $this->syncLocation($property, $area, $data);
            $this->syncAttributes($property, $data['attributes'] ?? []);
            $this->storeMedia(
                $property,
                $property->organization,
                $request->file('primary_photo'),
                $request->file('photos', []),
                $request->file('floor_plan'),
                $data['video_url'] ?? null,
                $data['media_url'] ?? null,
                $data['media_caption'] ?? null
            );

            if ($previousStatus !== $newStatus) {
                ListingStatusHistory::create([
                    'property_id' => $property->id,
                    'actor_user_id' => $actor->id,
                    'from_status' => $previousStatus,
                    'to_status' => $newStatus,
                    'reason' => 'Updated from Seller CRM workspace.',
                ]);
            }

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'organization_id' => $property->organization_id,
                'action' => 'property.updated',
                'auditable_type' => Property::class,
                'auditable_id' => $property->id,
                'new_values' => ['status' => $newStatus, 'asking_price' => $property->asking_price],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $property->fresh(['category', 'area', 'location', 'attributes', 'media']);
        });
    }

    public function updateStatus(Property $property, User $actor, string $status, ?string $reason, Request $request): Property
    {
        return DB::transaction(function () use ($property, $actor, $status, $reason, $request): Property {
            $previous = $property->status;
            if ($previous === $status) {
                return $property;
            }

            $property->update([
                'status' => $status,
                'published_at' => $status === 'published' ? ($property->published_at ?? now()) : $property->published_at,
            ]);

            ListingStatusHistory::create([
                'property_id' => $property->id,
                'actor_user_id' => $actor->id,
                'from_status' => $previous,
                'to_status' => $status,
                'reason' => $reason ?: 'Status updated in Seller CRM.',
            ]);

            AuditLog::create([
                'actor_user_id' => $actor->id,
                'organization_id' => $property->organization_id,
                'action' => 'property.status_changed',
                'auditable_type' => Property::class,
                'auditable_id' => $property->id,
                'old_values' => ['status' => $previous],
                'new_values' => ['status' => $status],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $property;
        });
    }

    private function resolveInitialStatus(Organization $organization, OrganizationMember $member, string $requested): string
    {
        if (! $member->hasPermission('listings.publish')) {
            return 'draft';
        }

        if ($requested === 'published' && $organization->verification_status === 'verified') {
            return 'published';
        }

        return $requested === 'draft' ? 'draft' : 'pending_review';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncLocation(Property $property, Area $area, array $data): void
    {
        $upazila = $area->upazila;
        $district = $upazila?->district ?? $area->district;
        $division = $district?->division;

        PropertyLocation::updateOrCreate(
            ['property_id' => $property->id],
            [
                'division_id' => $division?->id,
                'district_id' => $district?->id,
                'upazila_id' => $upazila?->id,
                'area_id' => $area->id,
                'locality_id' => $data['locality_id'] ?? null,
                'road_no' => $data['road_no'] ?? null,
                'house_no' => $data['house_no'] ?? null,
                'block_sector' => $data['block_sector'] ?? null,
                'postal_code' => $area->postal_code,
                'formatted_address' => $data['address'] ?? $area->name_en,
                'latitude' => $data['latitude'] ?? $area->latitude,
                'longitude' => $data['longitude'] ?? $area->longitude,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function syncAttributes(Property $property, array $attributes): void
    {
        foreach ($attributes as $key => $value) {
            $cleanKey = Str::slug((string) $key, '_');
            if ($cleanKey === '' || $value === null || trim((string) $value) === '') {
                continue;
            }

            PropertyAttribute::updateOrCreate(
                ['property_id' => $property->id, 'attribute_key' => $cleanKey],
                ['attribute_value' => trim((string) $value)]
            );
        }
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storeMedia(
        Property $property,
        Organization $organization,
        ?UploadedFile $primaryPhoto,
        array $files,
        ?UploadedFile $floorPlan,
        ?string $videoUrl,
        ?string $mediaUrl,
        ?string $mediaCaption
    ): void {
        $existingCount = $property->media()->count();
        $hasPrimary = $property->media()->where('is_primary', true)->exists();
        $sortOrder = $existingCount + 1;

        if ($primaryPhoto instanceof UploadedFile && $primaryPhoto->isValid()) {
            if ($hasPrimary) {
                $property->media()->where('is_primary', true)->update(['is_primary' => false]);
            }
            $storedPrimary = $this->imageOptimizer->storeOptimized($primaryPhoto, "properties/{$organization->id}/{$property->id}");
            PropertyMedia::create([
                'property_id' => $property->id,
                'media_type' => 'image',
                'disk' => 'public',
                'path' => $storedPrimary['path'],
                'thumbnail_path' => $storedPrimary['thumbnail_path'],
                'caption' => $mediaCaption ?: ($property->title.' - Cover'),
                'is_primary' => true,
                'sort_order' => 0,
            ]);
            $hasPrimary = true;
        }

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $stored = $this->imageOptimizer->storeOptimized($file, "properties/{$organization->id}/{$property->id}");
            PropertyMedia::create([
                'property_id' => $property->id,
                'media_type' => 'image',
                'disk' => 'public',
                'path' => $stored['path'],
                'thumbnail_path' => $stored['thumbnail_path'],
                'caption' => $mediaCaption ?: $property->title,
                'is_primary' => ! $hasPrimary,
                'sort_order' => $sortOrder++,
            ]);
            $hasPrimary = true;
        }

        if ($floorPlan instanceof UploadedFile && $floorPlan->isValid()) {
            $storedPlan = $this->imageOptimizer->storeOptimized($floorPlan, "properties/{$organization->id}/{$property->id}/floor-plans");
            PropertyMedia::create([
                'property_id' => $property->id,
                'media_type' => 'floor_plan',
                'disk' => 'public',
                'path' => $storedPlan['path'],
                'thumbnail_path' => $storedPlan['thumbnail_path'],
                'caption' => $property->title.' - Floor Plan',
                'is_primary' => false,
                'sort_order' => $sortOrder++,
            ]);
        }

        if (is_string($videoUrl) && trim($videoUrl) !== '') {
            PropertyMedia::create([
                'property_id' => $property->id,
                'media_type' => 'video',
                'disk' => 'public',
                'path' => trim($videoUrl),
                'thumbnail_path' => null,
                'caption' => $property->title.' - Video Tour',
                'is_primary' => false,
                'sort_order' => $sortOrder++,
            ]);
        }

        if (is_string($mediaUrl) && trim($mediaUrl) !== '') {
            PropertyMedia::create([
                'property_id' => $property->id,
                'media_type' => 'image',
                'disk' => 'public',
                'path' => trim($mediaUrl),
                'thumbnail_path' => trim($mediaUrl),
                'caption' => $mediaCaption ?: $property->title,
                'is_primary' => ! $hasPrimary,
                'sort_order' => $sortOrder,
            ]);
        }
    }

    private function generateReferenceCode(): string
    {
        do {
            $code = 'FMP-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        } while (Property::withTrashed()->where('reference_code', $code)->exists());

        return $code;
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'property';
        }

        do {
            $slug = $base.'-'.strtolower(Str::random(5));
        } while (Property::withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }
}
