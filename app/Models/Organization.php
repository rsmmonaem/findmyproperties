<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'owner_user_id',
        'name',
        'slug',
        'type',
        'logo_path',
        'phone',
        'email',
        'address',
        'trade_license_number',
        'rehab_membership_number',
        'description',
        'verification_status',
        'verified_by',
        'verified_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(OrganizationRole::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function pipelineStages(): HasMany
    {
        return $this->hasMany(CrmPipelineStage::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function callTasks(): HasMany
    {
        return $this->hasMany(CallTask::class);
    }

    public function followUpTasks(): HasMany
    {
        return $this->hasMany(FollowUpTask::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function sellerAgentRelationships(): HasMany
    {
        return $this->hasMany(SellerAgentRelationship::class);
    }

    public function commissionAgreements(): HasMany
    {
        return $this->hasMany(CommissionAgreement::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function commissionLedgerEntries(): HasMany
    {
        return $this->hasMany(CommissionLedger::class);
    }

    public function adCampaigns(): HasMany
    {
        return $this->hasMany(AdCampaign::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(ReportComplaint::class, 'reportable');
    }
}
