<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizationRole extends Model
{
    use HasUuids;

    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'description',
        'permissions_json',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'permissions_json' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(OrganizationPermission::class, 'organization_role_permission', 'role_id', 'permission_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(OrganizationMember::class, 'role_id');
    }
}
