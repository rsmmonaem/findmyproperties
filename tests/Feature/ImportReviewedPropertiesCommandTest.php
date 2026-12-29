<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportReviewedPropertiesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_approved_reviewed_properties_and_optimizes_local_images(): void
    {
        $this->seed();
        Storage::fake('public');

        // Create a temporary valid PNG image
        $imgPath = tempnam(sys_get_temp_dir(), 'fmp_test_').'.png';
        $im = imagecreatetruecolor(100, 80);
        imagepng($im, $imgPath);

        $jsonPath = tempnam(sys_get_temp_dir(), 'fmp_rev_').'.json';
        file_put_contents($jsonPath, json_encode([
            [
                'title' => '3 Bedroom Ready Apartment in Bashundhara',
                'listing_url' => 'https://example.com/listing/bashundhara-101',
                'source' => 'Partner Portal',
                'price' => '14500000',
                'location' => 'Bashundhara R/A, Dhaka',
                'property_type' => 'Apartment / Flat',
                'bedrooms' => '3',
                'bathrooms' => '3',
                'size_sqft' => '1650',
                'description' => 'South facing modern apartment.',
                'seller_display_name' => 'Test Partner Realty',
                'seller_type' => 'agency',
                'seller_contact_verified' => 'yes',
                'image_urls' => $imgPath,
                'review_status' => 'approved',
                'notes' => 'Verified test record',
            ],
            [
                'title' => 'Skipped Pending Property',
                'listing_url' => 'https://example.com/listing/pending-102',
                'source' => 'Partner Portal',
                'review_status' => 'pending',
            ],
        ], JSON_UNESCAPED_UNICODE));

        $this->artisan('fmp:import-reviewed', ['--file' => $jsonPath])
            ->assertExitCode(0);

        $property = Property::where('title', '3 Bedroom Ready Apartment in Bashundhara')->first();
        $this->assertNotNull($property);
        $this->assertSame('published', $property->status);
        $this->assertSame(14500000, $property->asking_price);
        $this->assertStringContainsString('Source: Partner Portal', $property->description);
        $this->assertNotNull($property->location);
        $this->assertSame(1, $property->media()->count());
        $this->assertSame(1, $property->statusHistory()->count());

        // Pending record must be skipped by default
        $this->assertNull(Property::where('title', 'Skipped Pending Property')->first());

        // Re-running must remain idempotent
        $this->artisan('fmp:import-reviewed', ['--file' => $jsonPath])
            ->assertExitCode(0);
        $this->assertSame(1, Property::where('reference_code', $property->reference_code)->count());

        @unlink($imgPath);
        @unlink($jsonPath);
    }
}
