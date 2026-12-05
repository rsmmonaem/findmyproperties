<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'property_id',
        'buyer_user_id',
        'assigned_employee_id',
        'assigned_agent_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'message',
        'preferred_contact',
        'source',
        'stage_id',
        'priority',
        'estimated_budget',
        'next_follow_up_at',
        'last_contacted_at',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'consent_given',
        'consent_given_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'estimated_budget' => 'integer',
            'next_follow_up_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'consent_given' => 'boolean',
            'consent_given_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function assignedEmployee(): BelongsTo
    {
        return $this->belongsTo(OrganizationMember::class, 'assigned_employee_id');
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(CrmPipelineStage::class, 'stage_id');
    }

    public function attribution(): HasOne
    {
        return $this->hasOne(LeadAttribution::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->orderByDesc('created_at');
    }

    public function callTasks(): HasMany
    {
        return $this->hasMany(CallTask::class)->orderBy('scheduled_at');
    }

    public function followUpTasks(): HasMany
    {
        return $this->hasMany(FollowUpTask::class)->orderBy('due_at');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->orderBy('scheduled_at');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function scopeForOrganization(Builder $query, string $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }
}
