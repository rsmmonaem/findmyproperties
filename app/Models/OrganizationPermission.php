<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OrganizationPermission extends Model
{
    use HasUuids;

    protected $fillable = [
        'key',
        'group',
        'label',
        'description',
    ];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(OrganizationRole::class, 'organization_role_permission', 'permission_id', 'role_id');
    }
}
