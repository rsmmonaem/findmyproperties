<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallTask extends Model
{
    use HasUuids;

    protected $fillable = [
        'organization_id',
        'lead_id',
        'assigned_employee_id',
        'scheduled_at',
        'status',
        'outcome',
        'duration_seconds',
        'notes',
        'next_action',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'duration_seconds' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignedEmployee(): BelongsTo
    {
        return $this->belongsTo(OrganizationMember::class, 'assigned_employee_id');
    }

    public function scopeForOrganization(Builder $query, string $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('scheduled_at', now()->toDateString())
            ->whereIn('status', ['scheduled', 'pending']);
    }

    public function scopeTomorrow(Builder $query): Builder
    {
        return $query->whereDate('scheduled_at', now()->addDay()->toDateString())
            ->whereIn('status', ['scheduled', 'pending']);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('scheduled_at', '<', now())
            ->whereIn('status', ['scheduled', 'pending']);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopeMissed(Builder $query): Builder
    {
        return $query->where('status', 'missed');
    }
}
