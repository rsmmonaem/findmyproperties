<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Property extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'reference_code',
        'organization_id',
        'created_by_user_id',
        'category_id',
        'intent',
        'title',
        'title_bn',
        'slug',
        'description',
        'description_bn',
        'asking_price',
        'currency',
        'negotiable',
        'price_per_sqft',
        'service_charge',
        'size_value',
        'size_unit',
        'bedrooms',
        'bathrooms',
        'balconies',
        'floor_number',
        'total_floors',
        'parking_spaces',
        'furnishing_status',
        'construction_status',
        'facing',
        'status',
        'verification_status',
        'is_featured',
        'is_sponsored',
        'is_direct_owner',
        'is_rajuk_approved',
        'area_id',
        'locality_id',
        'address',
        'latitude',
        'longitude',
        'views_count',
        'enquiries_count',
        'saves_count',
        'published_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'asking_price' => 'integer',
            'negotiable' => 'boolean',
            'price_per_sqft' => 'decimal:2',
            'service_charge' => 'decimal:2',
            'size_value' => 'decimal:2',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'balconies' => 'integer',
            'floor_number' => 'integer',
            'total_floors' => 'integer',
            'parking_spaces' => 'integer',
            'is_featured' => 'boolean',
            'is_sponsored' => 'boolean',
            'is_direct_owner' => 'boolean',
            'is_rajuk_approved' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'views_count' => 'integer',
            'enquiries_count' => 'integer',
            'saves_count' => 'integer',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class, 'category_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class);
    }

    public function location(): HasOne
    {
        return $this->hasOne(PropertyLocation::class);
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(PropertyAttribute::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(PropertyMedia::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PropertyDocument::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ListingStatusHistory::class)->orderByDesc('created_at');
    }

    public function savedBy(): HasMany
    {
        return $this->hasMany(SavedProperty::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function commissionAgreements(): HasMany
    {
        return $this->hasMany(CommissionAgreement::class);
    }

    public function adCreatives(): HasMany
    {
        return $this->hasMany(AdCreative::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(ReportComplaint::class, 'reportable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('verification_status', 'verified');
    }

    public function scopeForOrganization(Builder $query, string $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function scopeWithinRadius(Builder $query, float $latitude, float $longitude, int $radiusMeters): Builder
    {
        $conn = DB::connection($this->getConnectionName());
        if ($conn->getDriverName() === 'pgsql') {
            $hasPostgis = (bool) $conn->selectOne("SELECT 1 FROM pg_extension WHERE extname = 'postgis'");
            if ($hasPostgis) {
                return $query->whereRaw(
                    'ST_DWithin(geo_point, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)',
                    [$longitude, $latitude, $radiusMeters]
                );
            }

            $radiusKm = $radiusMeters / 1000.0;

            return $query->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->whereRaw(
                    '(6371 * acos(LEAST(1.0, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))) <= ?',
                    [$latitude, $longitude, $latitude, $radiusKm]
                );
        }

        return $query;
    }
}
