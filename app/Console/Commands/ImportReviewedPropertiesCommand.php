<?php

namespace App\Console\Commands;

use App\Models\Area;
use App\Models\District;
use App\Models\ListingStatusHistory;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationRole;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyLocation;
use App\Models\PropertyMedia;
use App\Models\User;
use App\Models\UserPersona;
use App\Models\UserProfile;
use App\Modules\SellerCrm\Services\ImageOptimizationService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ImportReviewedPropertiesCommand extends Command
{
    protected $signature = 'fmp:import-reviewed
        {--file=/Users/rsmmonaem/Downloads/property_review_exporter/data/properties.json : Path to properties.json or properties.csv exported by property_review_exporter}
        {--include-pending : Also import records with review_status=pending as pending_review}
        {--download-images : Download remote image_urls and optimize them locally via ImageOptimizationService}';

    protected $description = 'Import operator-reviewed, authorized property records from property_review_exporter JSON/CSV into FindMyProperties';

    public function handle(ImageOptimizationService $imageOptimizer): int
    {
        $rawPath = (string) $this->option('file');
        $path = str_starts_with($rawPath, '/') ? $rawPath : base_path($rawPath);

        if (! is_file($path)) {
            $this->error("Import file not found: {$path}");
            $this->line('Run property_review_exporter (python main.py) first to generate data/properties.json.');

            return self::FAILURE;
        }

        $records = $this->loadRecords($path);
        if ($records === []) {
            $this->warn('No property records found in import file.');

            return self::SUCCESS;
        }

        $includePending = (bool) $this->option('include-pending');
        $downloadImages = (bool) $this->option('download-images');
        $dhakaDistrict = District::where('slug', 'dhaka-district')->first() ?? District::first();
        $defaultArea = Area::where('slug', 'gulshan')->first() ?? Area::first();
        $ownerRole = OrganizationRole::where('slug', 'owner')->first();
        $defaultCat = PropertyCategory::where('slug', 'apartment-flat')->first() ?? PropertyCategory::first();
        $allAreas = Area::with('district')->get();

        if (! $defaultCat) {
            $this->error('No PropertyCategory records exist in the database. Seed categories first.');

            return self::FAILURE;
        }

        $imported = 0;
        $skipped = 0;

        foreach ($records as $index => $row) {
            if (! is_array($row)) {
                $skipped++;
                continue;
            }

            $reviewStatus = strtolower(trim((string) ($row['review_status'] ?? 'pending')));
            if ($reviewStatus !== 'approved' && ! ($includePending && $reviewStatus === 'pending')) {
                $skipped++;
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));
            $listingUrl = trim((string) ($row['listing_url'] ?? ''));
            if ($title === '' || $listingUrl === '') {
                $skipped++;
                continue;
            }

            try {
                DB::transaction(function () use (
                    $row,
                    $reviewStatus,
                    $title,
                    $listingUrl,
                    $downloadImages,
                    $dhakaDistrict,
                    $defaultArea,
                    $ownerRole,
                    $defaultCat,
                    $allAreas,
                    $imageOptimizer
                ): void {
                    $sellerName = trim((string) ($row['seller_display_name'] ?? '')) ?: 'FindMyProperties Partner Seller';
                    $sellerType = strtolower(trim((string) ($row['seller_type'] ?? 'unknown')));
                    $orgType = match ($sellerType) {
                        'agency' => 'agency',
                        'developer' => 'developer',
                        default => 'individual',
                    };

                    $sellerSlug = Str::slug($sellerName) ?: 'partner-seller';
                    $sellerEmail = "partner-{$sellerSlug}@findmyproperties.xyz";

                    $user = User::firstOrCreate(
                        ['email' => $sellerEmail],
                        [
                            'name' => $sellerName,
                            'password' => Hash::make(Str::random(24)),
                            'signup_persona' => 'seller',
                            'active_persona' => 'seller',
                            'status' => 'active',
                        ]
                    );

                    UserProfile::firstOrCreate(
                        ['user_id' => $user->id],
                        [
                            'display_name' => $sellerName,
                            'city' => 'Dhaka',
                            'country' => 'Bangladesh',
                        ]
                    );

                    UserPersona::firstOrCreate(
                        ['user_id' => $user->id, 'persona' => 'seller'],
                        ['status' => 'active', 'completion_pct' => 70, 'activated_at' => now()]
                    );

                    $isVerified = strtolower(trim((string) ($row['seller_contact_verified'] ?? 'no'))) === 'yes';

                    $org = Organization::firstOrCreate(
                        ['slug' => $sellerSlug],
                        [
                            'owner_user_id' => $user->id,
                            'name' => $sellerName,
                            'type' => $orgType,
                            'email' => $sellerEmail,
                            'address' => 'Dhaka, Bangladesh',
                            'verification_status' => $isVerified ? 'verified' : 'unverified',
                            'verified_at' => $isVerified ? now() : null,
                            'status' => 'active',
                        ]
                    );

                    if ($ownerRole) {
                        OrganizationMember::firstOrCreate(
                            ['organization_id' => $org->id, 'user_id' => $user->id],
                            [
                                'role_id' => $ownerRole->id,
                                'status' => 'active',
                                'joined_at' => now(),
                            ]
                        );
                    }

                    $hash = substr(sha1($listingUrl), 0, 12);
                    $refCode = 'FMP-REV-'.$hash;

                    $rawPrice = preg_replace('/[^\d.]/', '', (string) ($row['price'] ?? ''));
                    $price = is_numeric($rawPrice) && (float) $rawPrice > 0 ? (int) round((float) $rawPrice) : 0;

                    $rawSize = preg_replace('/[^\d.]/', '', (string) ($row['size_sqft'] ?? ''));
                    $size = is_numeric($rawSize) && (float) $rawSize > 0 ? (float) $rawSize : 1200.0;

                    $category = $this->resolveCategory((string) ($row['property_type'] ?? ''), $defaultCat);
                    $locationText = trim((string) ($row['location'] ?? ''));
                    $area = $this->resolveArea($locationText, $allAreas, $defaultArea);

                    $sourceLabel = trim((string) ($row['source'] ?? '')) ?: 'Reviewed Partner Source';
                    $description = trim((string) ($row['description'] ?? ''));
                    $attributionLine = "Source: {$sourceLabel} ({$listingUrl})";
                    $fullDescription = $description !== '' ? "{$description}\n\n{$attributionLine}" : $attributionLine;

                    $propertyStatus = $reviewStatus === 'approved' ? 'published' : 'pending_review';
                    $slug = Str::limit(Str::slug($title), 140, '').'-rev-'.$hash;

                    $property = Property::updateOrCreate(
                        ['reference_code' => $refCode],
                        [
                            'organization_id' => $org->id,
                            'created_by_user_id' => $user->id,
                            'category_id' => $category->id,
                            'intent' => str_contains(strtolower($title.' '.$listingUrl), 'rent') ? 'rent' : 'buy',
                            'title' => Str::limit($title, 250, ''),
                            'slug' => $slug,
                            'description' => $fullDescription,
                            'asking_price' => $price,
                            'currency' => 'BDT',
                            'negotiable' => true,
                            'price_per_sqft' => $size > 0 && $price > 0 ? round($price / $size, 2) : null,
                            'size_value' => $size,
                            'size_unit' => 'sqft',
                            'bedrooms' => is_numeric($row['bedrooms'] ?? null) ? (int) $row['bedrooms'] : null,
                            'bathrooms' => is_numeric($row['bathrooms'] ?? null) ? (int) $row['bathrooms'] : null,
                            'status' => $propertyStatus,
                            'verification_status' => $isVerified ? 'verified' : 'unverified',
                            'area_id' => $area?->id,
                            'address' => $locationText !== '' ? $locationText : (($area?->name_en ?? 'Dhaka').', Bangladesh'),
                            'latitude' => $area?->latitude ?? 23.7925,
                            'longitude' => $area?->longitude ?? 90.4078,
                            'published_at' => $propertyStatus === 'published' ? now() : null,
                            'expires_at' => $propertyStatus === 'published' ? now()->addDays(90) : null,
                        ]
                    );

                    PropertyLocation::updateOrCreate(
                        ['property_id' => $property->id],
                        [
                            'division_id' => $area?->district?->division_id,
                            'district_id' => $area?->district_id ?? $dhakaDistrict?->id,
                            'upazila_id' => $area?->upazila_id,
                            'area_id' => $area?->id,
                            'full_address' => $property->address,
                            'latitude' => $property->latitude,
                            'longitude' => $property->longitude,
                        ]
                    );

                    $this->syncMedia($property, $org, $row, $downloadImages, $imageOptimizer);

                    if ($property->statusHistory()->count() === 0) {
                        ListingStatusHistory::create([
                            'property_id' => $property->id,
                            'from_status' => null,
                            'to_status' => $propertyStatus,
                            'changed_by' => $user->id,
                            'reason' => "Imported from operator-reviewed export ({$sourceLabel})",
                            'created_at' => now(),
                        ]);
                    }
                });

                $imported++;
            } catch (\Throwable $e) {
                $skipped++;
                $this->warn("Row #{$index} skipped ({$title}): {$e->getMessage()}");
            }
        }

        $this->info("Imported {$imported} reviewed properties (skipped {$skipped}).");

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadRecords(string $path): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === 'csv') {
            $handle = fopen($path, 'rb');
            if ($handle === false) {
                return [];
            }
            $header = fgetcsv($handle);
            if (! is_array($header)) {
                fclose($handle);

                return [];
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $rows = [];
            while (($line = fgetcsv($handle)) !== false) {
                if (count($line) !== count($header)) {
                    continue;
                }
                $rows[] = array_combine($header, $line);
            }
            fclose($handle);

            return $rows;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function syncMedia(
        Property $property,
        Organization $org,
        array $row,
        bool $downloadImages,
        ImageOptimizationService $imageOptimizer
    ): void {
        if ($property->media()->count() > 0) {
            return;
        }

        $rawImages = $row['image_urls'] ?? '';
        $candidates = is_array($rawImages)
            ? $rawImages
            : (preg_split('/[\s,|]+/', trim((string) $rawImages)) ?: []);
        $candidates = array_values(array_filter(array_map('trim', $candidates)));

        foreach ($candidates as $idx => $candidate) {
            $storedPath = null;
            $thumbPath = null;

            if (is_file($candidate)) {
                $mime = mime_content_type($candidate) ?: 'image/jpeg';
                if (str_starts_with($mime, 'image/')) {
                    $uploaded = new UploadedFile($candidate, basename($candidate), $mime, null, true);
                    $stored = $imageOptimizer->storeOptimized($uploaded, "properties/{$org->id}/{$property->id}");
                    $storedPath = $stored['path'];
                    $thumbPath = $stored['thumbnail_path'];
                }
            } elseif (filter_var($candidate, FILTER_VALIDATE_URL)) {
                if ($downloadImages && $this->isSafeRemoteImageUrl($candidate)) {
                    $stored = $this->downloadAndOptimize($candidate, "properties/{$org->id}/{$property->id}", $imageOptimizer);
                    $storedPath = $stored['path'] ?? null;
                    $thumbPath = $stored['thumbnail_path'] ?? null;
                }

                if ($storedPath === null) {
                    $storedPath = $candidate;
                    $thumbPath = $candidate;
                }
            }

            if ($storedPath === null) {
                continue;
            }

            PropertyMedia::create([
                'property_id' => $property->id,
                'media_type' => 'image',
                'disk' => 'public',
                'path' => $storedPath,
                'thumbnail_path' => $thumbPath,
                'caption' => $property->title,
                'is_primary' => $idx === 0,
                'sort_order' => $idx + 1,
            ]);
        }
    }

    private function isSafeRemoteImageUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($scheme !== 'https' || $host === '' || $host === 'localhost') {
            return false;
        }

        $ip = gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return true;
    }

    /**
     * @return array{path: string, thumbnail_path: string}|null
     */
    private function downloadAndOptimize(string $url, string $directory, ImageOptimizationService $imageOptimizer): ?array
    {
        try {
            $resp = Http::timeout(10)->withHeaders(['Accept' => 'image/*'])->get($url);
            if (! $resp->successful()) {
                return null;
            }
            $body = $resp->body();
            if ($body === '' || strlen($body) > 8 * 1024 * 1024) {
                return null;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'fmp_img_');
            if ($tmp === false) {
                return null;
            }
            file_put_contents($tmp, $body);
            $mime = mime_content_type($tmp) ?: '';
            if (! str_starts_with($mime, 'image/')) {
                @unlink($tmp);

                return null;
            }

            $uploaded = new UploadedFile($tmp, 'imported.jpg', $mime, null, true);
            $result = $imageOptimizer->storeOptimized($uploaded, $directory);
            @unlink($tmp);

            return $result;
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveCategory(string $rawType, PropertyCategory $fallback): PropertyCategory
    {
        $t = strtolower(trim($rawType));
        $slug = match (true) {
            str_contains($t, 'commercial') || str_contains($t, 'office') => 'office-space',
            str_contains($t, 'shop') || str_contains($t, 'showroom') => 'shop-showroom',
            str_contains($t, 'industrial') => 'industrial-space',
            str_contains($t, 'duplex') => 'duplex',
            str_contains($t, 'house') || str_contains($t, 'independent') => 'independent-house',
            str_contains($t, 'plot') || str_contains($t, 'land') => 'residential-plot',
            str_contains($t, 'studio') => 'studio-apartment',
            str_contains($t, 'sublet') || str_contains($t, 'room') => 'sublet-room',
            default => 'apartment-flat',
        };

        return PropertyCategory::where('slug', $slug)->first() ?? $fallback;
    }

    private function resolveArea(string $locationText, $allAreas, ?Area $fallback): ?Area
    {
        $haystack = strtolower($locationText);
        foreach ($allAreas as $area) {
            if ($haystack !== '' && str_contains($haystack, strtolower($area->name_en))) {
                return $area;
            }
        }

        return $fallback;
    }
}
