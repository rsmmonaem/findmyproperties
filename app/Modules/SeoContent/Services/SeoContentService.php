<?php

namespace App\Modules\SeoContent\Services;

use App\Models\Area;
use App\Models\Division;
use App\Models\Property;
use Illuminate\Support\Facades\Route;

class SeoContentService
{
    /**
     * Build dynamic XML sitemap for public landing pages, Bangladesh locations, and published properties.
     */
    public function buildSitemapXml(): string
    {
        $entries = [
            [
                'loc' => url('/'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'daily',
                'priority' => '1.0',
            ],
            [
                'loc' => route('listings.index'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'hourly',
                'priority' => '0.9',
            ],
        ];

        $divisions = Division::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'updated_at']);

        foreach ($divisions as $division) {
            $entries[] = [
                'loc' => route('listings.index', ['intent' => 'buy', 'division' => $division->slug]),
                'lastmod' => ($division->updated_at ?? now())->toAtomString(),
                'changefreq' => 'daily',
                'priority' => '0.8',
            ];
        }

        $areas = Area::query()
            ->with('upazila.district.division:id,slug')
            ->where('is_active', true)
            ->orderByDesc('is_popular')
            ->orderBy('sort_order')
            ->limit(1000)
            ->get(['id', 'upazila_id', 'slug', 'is_popular', 'updated_at']);

        foreach ($areas as $area) {
            $lastmod = ($area->updated_at ?? now())->toAtomString();

            foreach (['buy', 'rent'] as $intent) {
                $entries[] = [
                    'loc' => route('listings.index', ['intent' => $intent, 'area' => $area->slug]),
                    'lastmod' => $lastmod,
                    'changefreq' => 'daily',
                    'priority' => $area->is_popular ? '0.8' : '0.7',
                ];
            }
        }

        $properties = Property::query()
            ->published()
            ->orderByDesc('published_at')
            ->limit(5000)
            ->get(['id', 'slug', 'updated_at', 'published_at']);

        foreach ($properties as $property) {
            $loc = Route::has('listings.show')
                ? route('listings.show', $property->slug)
                : url('/properties/'.$property->slug);

            $entries[] = [
                'loc' => $loc,
                'lastmod' => ($property->updated_at ?? $property->published_at ?? now())->toAtomString(),
                'changefreq' => 'daily',
                'priority' => '0.9',
            ];
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($entries as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lastmod = htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $changefreq = htmlspecialchars($entry['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $priority = htmlspecialchars($entry['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $lines[] = '  <url>';
            $lines[] = "    <loc>{$loc}</loc>";
            $lines[] = "    <lastmod>{$lastmod}</lastmod>";
            $lines[] = "    <changefreq>{$changefreq}</changefreq>";
            $lines[] = "    <priority>{$priority}</priority>";
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    public function buildRobotsTxt(): string
    {
        $sitemapUrl = url('/sitemap.xml');

        return implode("\n", [
            'User-agent: *',
            'Disallow: /admin/',
            'Disallow: /crm/',
            'Disallow: /agent/',
            'Disallow: /notifications',
            'Disallow: /ads/campaigns',
            'Disallow: /api/',
            '',
            "Sitemap: {$sitemapUrl}",
            '',
        ]);
    }

    /**
     * Build schema.org RealEstateListing JSON-LD payload for SSR property detail pages.
     *
     * @return array<string, mixed>
     */
    public function buildPropertyJsonLd(Property $property): array
    {
        $property->loadMissing(['area.district.division', 'category', 'organization']);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => $property->title,
            'description' => $property->description,
            'url' => url('/properties/'.$property->slug),
            'datePosted' => $property->published_at?->toAtomString(),
            'offers' => [
                '@type' => 'Offer',
                'price' => $property->asking_price,
                'priceCurrency' => $property->currency ?? 'BDT',
                'availability' => $property->status === 'published'
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $property->address,
                'addressLocality' => $property->area?->name_en,
                'addressRegion' => $property->area?->district?->name_en,
                'addressCountry' => 'BD',
            ],
        ];
    }
}
