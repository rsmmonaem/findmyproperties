<?php

namespace App\Console\Commands;

use App\Models\AgentProfile;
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
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportWpAgentsCommand extends Command
{
    protected $signature = 'fmp:import-wp-agents {--file=storage/app/import/wp_agents_properties.json}';

    protected $description = 'Natively import audited WordPress Houzez agents (4+ posts) and their properties into FindMyProperties PostgreSQL schema';

    public function handle(): int
    {
        $path = base_path($this->option('file'));
        if (! is_file($path)) {
            $this->error("Import file not found: {$path}");

            return self::FAILURE;
        }

        $payload = json_decode((string) file_get_contents($path), true);
        $agents = $payload['agents'] ?? [];
        if ($agents === []) {
            $this->warn('No agents found in JSON.');

            return self::SUCCESS;
        }

        $dhakaDistrict = District::where('slug', 'dhaka-district')->first() ?? District::first();
        $defaultArea = Area::where('slug', 'gulshan')->first() ?? Area::first();
        $ownerRole = OrganizationRole::where('slug', 'owner')->first();
        $defaultCat = PropertyCategory::where('slug', 'apartment-flat')->first() ?? PropertyCategory::first();

        $importedAgents = 0;
        $importedProps = 0;

        DB::transaction(function () use ($agents, $dhakaDistrict, $defaultArea, $ownerRole, $defaultCat, &$importedAgents, &$importedProps): void {
            foreach ($agents as $idx => $agentData) {
                $email = $agentData['email'] ?: Str::slug($agentData['name']).'@findmyproperties.xyz';
                $phone = preg_replace('/\s+/', '', (string) ($agentData['phone'] ?? ''));
                if ($phone === '') {
                    $phone = '+8801799'.str_pad((string) (100000 + $idx * 1111), 6, '0', STR_PAD_LEFT);
                }

                $user = User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $agentData['name'],
                        'phone' => $phone,
                        'password' => Hash::make('password'),
                        'signup_persona' => 'agent',
                        'active_persona' => 'agent',
                        'status' => 'active',
                        'email_verified_at' => now(),
                        'phone_verified_at' => now(),
                    ]
                );

                $bio = trim((string) ($agentData['bio'] ?? ''));
                if ($bio === '') {
                    $bio = "Verified FindMyProperties.xyz Senior Property Consultant specializing in prime Dhaka residential and commercial real estate.";
                }

                UserProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'display_name' => $agentData['name'],
                        'bio' => $bio,
                        'avatar_path' => $agentData['avatar_url'] ?? null,
                        'city' => 'Dhaka',
                        'country' => 'Bangladesh',
                    ]
                );

                foreach (['agent', 'seller'] as $p) {
                    UserPersona::updateOrCreate(
                        ['user_id' => $user->id, 'persona' => $p],
                        ['status' => 'active', 'completion_pct' => 95, 'activated_at' => now()]
                    );
                }

                AgentProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'agency_name' => $agentData['company'] ?: ($agentData['name'].' Realty'),
                        'license_number' => 'FMP-AGT-'.$agentData['wp_agent_id'],
                        'experience_years' => 5,
                        'bio' => $bio,
                        'primary_district_id' => $dhakaDistrict?->id,
                        'verification_status' => 'verified',
                        'verified_at' => now(),
                        'is_accepting_clients' => true,
                    ]
                );

                $orgSlug = Str::slug($agentData['name'].'-agency');
                $org = Organization::updateOrCreate(
                    ['slug' => $orgSlug],
                    [
                        'owner_user_id' => $user->id,
                        'name' => $agentData['name'].' Property Partners',
                        'type' => 'agency',
                        'logo_path' => $agentData['avatar_url'] ?? null,
                        'phone' => $phone,
                        'email' => $email,
                        'address' => 'Dhaka Metropolitan, Bangladesh',
                        'verification_status' => 'verified',
                        'verified_at' => now(),
                        'status' => 'active',
                    ]
                );

                if ($ownerRole) {
                    OrganizationMember::updateOrCreate(
                        ['organization_id' => $org->id, 'user_id' => $user->id],
                        [
                            'role_id' => $ownerRole->id,
                            'status' => 'active',
                            'joined_at' => now(),
                        ]
                    );
                }

                $importedAgents++;

                foreach ($agentData['properties'] ?? [] as $pData) {
                    $ref = 'FMP-WP-'.$pData['wp_id'];
                    $rawPrice = preg_replace('/[^\d.]/', '', (string) ($pData['price'] ?? ''));
                    $price = is_numeric($rawPrice) && (float) $rawPrice > 0 ? (int) round((float) $rawPrice) : 12500000;

                    $rawSize = preg_replace('/[^\d.]/', '', (string) ($pData['size'] ?? ''));
                    $size = is_numeric($rawSize) && (float) $rawSize > 0 ? (float) $rawSize : 1650.0;

                    $statuses = array_map('strtolower', $pData['statuses'] ?? []);
                    $intent = in_array('for rent', $statuses, true) || in_array('rent', $statuses, true) ? 'rent' : 'buy';

                    $types = array_map('strtolower', $pData['types'] ?? []);
                    $category = $this->resolveCategory($types, $defaultCat);

                    $area = $this->resolveArea($pData['areas'] ?? [], (string) ($pData['address'] ?? ''), $defaultArea);
                    $slug = Str::slug($pData['slug'] ?: $pData['title']).'-wp-'.$pData['wp_id'];

                    $property = Property::updateOrCreate(
                        ['reference_code' => $ref],
                        [
                            'organization_id' => $org->id,
                            'created_by_user_id' => $user->id,
                            'category_id' => $category->id,
                            'intent' => $intent,
                            'title' => html_entity_decode((string) $pData['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                            'slug' => $slug,
                            'description' => html_entity_decode(trim((string) $pData['description']), ENT_QUOTES | ENT_HTML5, 'UTF-8')
                                ?: 'Prime verified property in '.($area->name_en ?? 'Dhaka').' listed by '.$agentData['name'].'.',
                            'asking_price' => $price,
                            'currency' => 'BDT',
                            'negotiable' => true,
                            'price_per_sqft' => $size > 0 ? round($price / $size, 2) : null,
                            'size_value' => $size,
                            'size_unit' => 'sqft',
                            'bedrooms' => is_numeric($pData['bedrooms'] ?? null) ? (int) $pData['bedrooms'] : 3,
                            'bathrooms' => is_numeric($pData['bathrooms'] ?? null) ? (int) $pData['bathrooms'] : 3,
                            'balconies' => 2,
                            'parking_spaces' => 1,
                            'furnishing_status' => 'semi_furnished',
                            'construction_status' => 'ready',
                            'facing' => 'south',
                            'status' => 'published',
                            'verification_status' => 'verified',
                            'is_featured' => $importedProps < 4,
                            'area_id' => $area?->id,
                            'address' => $pData['address'] ?: (($area->name_en ?? 'Dhaka').', Bangladesh'),
                            'latitude' => $pData['lat'] ?? $area?->latitude ?? 23.7925,
                            'longitude' => $pData['lng'] ?? $area?->longitude ?? 90.4078,
                            'published_at' => now(),
                            'expires_at' => now()->addDays(90),
                        ]
                    );

                    PropertyLocation::updateOrCreate(
                        ['property_id' => $property->id],
                        [
                            'division_id' => $area?->district?->division_id,
                            'district_id' => $area?->district_id ?? $dhakaDistrict?->id,
                            'area_id' => $area?->id,
                            'full_address' => $property->address,
                            'latitude' => $property->latitude,
                            'longitude' => $property->longitude,
                        ]
                    );

                    $images = $pData['images'] ?? [];
                    if ($images === []) {
                        $images = ['https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=80'];
                    }

                    if ($property->media()->count() === 0) {
                        foreach ($images as $i => $imgUrl) {
                            PropertyMedia::create([
                                'property_id' => $property->id,
                                'media_type' => 'image',
                                'disk' => 'public',
                                'path' => $imgUrl,
                                'thumbnail_path' => $imgUrl,
                                'is_primary' => $i === 0,
                                'sort_order' => $i + 1,
                            ]);
                        }
                    }

                    if ($property->statusHistory()->count() === 0) {
                        ListingStatusHistory::create([
                            'property_id' => $property->id,
                            'from_status' => null,
                            'to_status' => 'published',
                            'changed_by' => $user->id,
                            'reason' => 'Imported from FindMyProperties WordPress migration',
                            'created_at' => now(),
                        ]);
                    }

                    $importedProps++;
                }
            }
        });

        $this->info("Imported {$importedAgents} audited agents and {$importedProps} properties cleanly.");

        return self::SUCCESS;
    }

    private function resolveCategory(array $types, PropertyCategory $fallback): PropertyCategory
    {
        $joined = implode(' ', $types);
        $slug = match (true) {
            str_contains($joined, 'commercial') || str_contains($joined, 'office') => 'office-space',
            str_contains($joined, 'shop') || str_contains($joined, 'showroom') => 'shop-showroom',
            str_contains($joined, 'duplex') => 'duplex',
            str_contains($joined, 'house') => 'independent-house',
            str_contains($joined, 'plot') || str_contains($joined, 'land') => 'residential-plot',
            str_contains($joined, 'studio') => 'studio-apartment',
            default => 'apartment-flat',
        };

        return PropertyCategory::where('slug', $slug)->first() ?? $fallback;
    }

    private function resolveArea(array $areas, string $address, ?Area $fallback): ?Area
    {
        $haystack = strtolower(implode(' ', $areas).' '.$address);
        $allAreas = Area::with('district')->get();
        foreach ($allAreas as $area) {
            if (str_contains($haystack, strtolower($area->name_en))) {
                return $area;
            }
        }

        return $fallback;
    }
}
