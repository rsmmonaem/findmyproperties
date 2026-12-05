<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizationMember extends Model
{
    use HasUuids;

    protected $fillable = [
        'organization_id',
        'user_id',
        'role_id',
        'job_title',
        'status',
        'permissions_json',
        'invited_by',
        'invited_at',
        'joined_at',
        'receives_round_robin_leads',
    ];

    protected function casts(): array
    {
        return [
            'permissions_json' => 'array',
            'invited_at' => 'datetime',
            'joined_at' => 'datetime',
            'receives_round_robin_leads' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(OrganizationRole::class, 'role_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function assignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_employee_id');
    }

    public function callTasks(): HasMany
    {
        return $this->hasMany(CallTask::class, 'assigned_employee_id');
    }

    public function followUpTasks(): HasMany
    {
        return $this->hasMany(FollowUpTask::class, 'assigned_employee_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'assigned_employee_id');
    }

    public function scopeForOrganization(Builder $query, string $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function hasPermission(string $permissionKey): bool
    {
        if (is_array($this->permissions_json) && array_key_exists($permissionKey, $this->permissions_json)) {
            return (bool) $this->permissions_json[$permissionKey];
        }

        $rolePermissions = $this->role?->permissions_json ?? [];
        if (in_array('*', $rolePermissions, true) || in_array($permissionKey, $rolePermissions, true)) {
            return true;
        }

        return $this->role?->permissions()->where('key', $permissionKey)->exists() ?? false;
    }
}
