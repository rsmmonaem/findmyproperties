<?php

declare(strict_types=1);

namespace App\Modules\Search\Data;

use App\Modules\Marketplace\Support\PriceFormatter;
use Illuminate\Http\Request;

final readonly class PropertySearchCriteria
{
    /**
     * @param  list<string>  $areaSlugs
     * @param  list<string>  $categorySlugs
     * @param  list<string>  $postedBy
     * @param  list<string>  $amenities
     */
    public function __construct(
        public ?string $keyword = null,
        public ?string $intent = null,
        public ?string $divisionSlug = null,
        public ?string $districtSlug = null,
        public array $areaSlugs = [],
        public array $categorySlugs = [],
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public ?float $minSize = null,
        public ?float $maxSize = null,
        public ?int $minBeds = null,
        public ?string $constructionStatus = null,
        public array $postedBy = [],
        public array $amenities = [],
        public bool $verifiedOnly = false,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public int $radiusKm = 5,
        public string $sort = 'newest',
        public int $page = 1,
        public int $perPage = 12,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $rawKeyword = $request->input('q', $request->input('keyword'));
        $keyword = is_string($rawKeyword) && trim($rawKeyword) !== '' ? mb_substr(trim($rawKeyword), 0, 120) : null;

        $rawIntent = $request->input('intent', $request->input('mode'));
        $intent = is_string($rawIntent) && trim($rawIntent) !== '' ? strtolower(trim($rawIntent)) : null;

        $areaInputs = [];
        $rawAreas = $request->input('areas', []);
        if (is_array($rawAreas)) {
            $areaInputs = array_merge($areaInputs, $rawAreas);
        } elseif (is_string($rawAreas) && $rawAreas !== '') {
            $areaInputs = array_merge($areaInputs, explode(',', $rawAreas));
        }
        if (is_string($request->input('area')) && $request->input('area') !== '') {
            $areaInputs[] = $request->input('area');
        }
        $areaSlugs = array_values(array_unique(array_filter(array_map(
            fn (mixed $val): string => self::normalizeAreaAlias(trim((string) $val)),
            $areaInputs
        ))));

        $catInputs = [];
        $rawCategory = $request->input('category');
        if (is_array($rawCategory)) {
            $catInputs = $rawCategory;
        } elseif (is_string($rawCategory) && $rawCategory !== '' && $rawCategory !== 'all') {
            $catInputs = explode(',', $rawCategory);
        }
        $categorySlugs = array_values(array_unique(array_filter(array_map(
            fn (mixed $val): string => self::normalizeCategoryAlias(trim((string) $val)),
            $catInputs
        ))));

        // Price resolution: explicit min_price/max_price takes precedence over budget preset
        [$presetMin, $presetMax] = PriceFormatter::parseBudgetPreset(
            is_string($request->input('budget')) ? $request->input('budget') : null
        );
        $minPrice = PriceFormatter::parseHumanBdt($request->input('min_price')) ?? $presetMin;
        $maxPrice = PriceFormatter::parseHumanBdt($request->input('max_price')) ?? $presetMax;

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        // Size & beds resolution (supports both numeric inputs and Home Page presets like "3bed-1800")
        $minSize = is_numeric($request->input('min_size')) ? max(0.0, (float) $request->input('min_size')) : null;
        $maxSize = is_numeric($request->input('max_size')) ? max(0.0, (float) $request->input('max_size')) : null;

        if ($minSize !== null && $maxSize !== null && $minSize > $maxSize) {
            [$minSize, $maxSize] = [$maxSize, $minSize];
        }

        $minBeds = self::parseBeds($request->input('beds'));
        $bedsPreset = $request->input('beds_area');
        if (is_string($bedsPreset) && $bedsPreset !== '' && $bedsPreset !== 'any') {
            [$presetBeds, $presetMinSize, $presetMaxSize] = self::parseBedsAreaPreset($bedsPreset);
            $minBeds ??= $presetBeds;
            $minSize ??= $presetMinSize;
            $maxSize ??= $presetMaxSize;
        }

        $rawConstruction = $request->input('construction_status');
        $constructionStatus = is_string($rawConstruction) && $rawConstruction !== '' && $rawConstruction !== 'any'
            ? strtolower(trim($rawConstruction))
            : null;

        $postedByRaw = $request->input('posted_by', []);
        $postedBy = is_array($postedByRaw)
            ? array_values(array_unique(array_filter(array_map(fn ($v) => strtolower(trim((string) $v)), $postedByRaw))))
            : [];

        $amenitiesRaw = $request->input('amenities', []);
        $amenities = is_array($amenitiesRaw)
            ? array_values(array_unique(array_filter(array_map(fn ($v) => strtolower(trim((string) $v)), $amenitiesRaw))))
            : [];

        $verifiedOnly = filter_var($request->input('verified_only', $request->input('verified', false)), FILTER_VALIDATE_BOOLEAN);

        $lat = is_numeric($request->input('lat')) ? (float) $request->input('lat') : null;
        $lng = is_numeric($request->input('lng')) ? (float) $request->input('lng') : null;
        $radiusKm = is_numeric($request->input('radius_km')) ? min(50, max(1, (int) $request->input('radius_km'))) : 5;

        $sort = is_string($request->input('sort')) ? strtolower(trim($request->input('sort'))) : 'newest';
        if (! in_array($sort, ['newest', 'price_asc', 'price_desc', 'verified_first', 'featured'], true)) {
            $sort = 'newest';
        }

        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(36, max(6, (int) $request->input('per_page', 12)));

        return new self(
            keyword: $keyword,
            intent: $intent,
            divisionSlug: is_string($request->input('division')) && $request->input('division') !== '' ? trim($request->input('division')) : null,
            districtSlug: is_string($request->input('district')) && $request->input('district') !== '' ? trim($request->input('district')) : null,
            areaSlugs: $areaSlugs,
            categorySlugs: $categorySlugs,
            minPrice: $minPrice,
            maxPrice: $maxPrice,
            minSize: $minSize,
            maxSize: $maxSize,
            minBeds: $minBeds,
            constructionStatus: $constructionStatus,
            postedBy: $postedBy,
            amenities: $amenities,
            verifiedOnly: $verifiedOnly,
            latitude: $lat,
            longitude: $lng,
            radiusKm: $radiusKm,
            sort: $sort,
            page: $page,
            perPage: $perPage,
        );
    }

    public function cacheKey(int $version): string
    {
        $payload = [
            'k' => $this->keyword,
            'i' => $this->intent,
            'div' => $this->divisionSlug,
            'dist' => $this->districtSlug,
            'areas' => $this->areaSlugs,
            'cats' => $this->categorySlugs,
            'pmin' => $this->minPrice,
            'pmax' => $this->maxPrice,
            'smin' => $this->minSize,
            'smax' => $this->maxSize,
            'beds' => $this->minBeds,
            'cons' => $this->constructionStatus,
            'by' => $this->postedBy,
            'am' => $this->amenities,
            'ver' => $this->verifiedOnly,
            'lat' => $this->latitude,
            'lng' => $this->longitude,
            'rad' => $this->radiusKm,
            'sort' => $this->sort,
            'page' => $this->page,
            'per' => $this->perPage,
        ];

        return 'fmp:search:v'.$version.':'.hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    public function activeFilterCount(): int
    {
        $count = 0;
        if ($this->keyword !== null) {
            $count++;
        }
        if ($this->intent !== null && $this->intent !== 'all') {
            $count++;
        }
        if ($this->areaSlugs !== []) {
            $count += count($this->areaSlugs);
        }
        if ($this->categorySlugs !== []) {
            $count += count($this->categorySlugs);
        }
        if ($this->minPrice !== null || $this->maxPrice !== null) {
            $count++;
        }
        if ($this->minSize !== null || $this->maxSize !== null) {
            $count++;
        }
        if ($this->minBeds !== null) {
            $count++;
        }
        if ($this->constructionStatus !== null) {
            $count++;
        }
        if ($this->postedBy !== []) {
            $count++;
        }
        if ($this->amenities !== []) {
            $count += count($this->amenities);
        }
        if ($this->verifiedOnly) {
            $count++;
        }

        return $count;
    }

    private static function normalizeAreaAlias(string $slug): string
    {
        return match (strtolower($slug)) {
            'gulshan-2', 'gulshan-1' => 'gulshan',
            'bashundhara' => 'bashundhara-ra',
            'mirpur-dohs' => 'mirpur',
            default => strtolower($slug),
        };
    }

    private static function normalizeCategoryAlias(string $slug): string
    {
        return match (strtolower($slug)) {
            'apartment', 'luxury-apartment' => 'apartment-flat',
            'independent' => 'independent-house',
            'commercial-floor' => 'office-space',
            'plot', 'residential-land' => 'residential-plot',
            default => strtolower($slug),
        };
    }

    private static function parseBeds(mixed $raw): ?int
    {
        if ($raw === null || $raw === '' || strtolower((string) $raw) === 'any') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', (string) $raw);
        if ($digits === '' || $digits === null) {
            return null;
        }

        $count = (int) $digits;

        return $count > 0 ? min(20, $count) : null;
    }

    /**
     * @return array{0: ?int, 1: ?float, 2: ?float}
     */
    private static function parseBedsAreaPreset(string $preset): array
    {
        return match ($preset) {
            '2bed-1200' => [2, 1000.0, 1400.0],
            '3bed-1800' => [3, 1600.0, 2400.0],
            '4bed-2600' => [4, 2500.0, 3800.0],
            '5bed-4000' => [5, 4000.0, null],
            default => [null, null, null],
        };
    }
}
