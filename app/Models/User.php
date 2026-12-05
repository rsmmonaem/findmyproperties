<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use LogicException;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable, SoftDeletes;

    /**
     * Intentionally excludes `is_platform_admin` and `platform_role` to prevent privilege escalation.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'signup_persona',
        'active_persona',
        'avatar_path',
        'locale',
        'status',
        'email_verified_at',
        'phone_verified_at',
        'last_login_at',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_platform_admin' => 'boolean',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $user): void {
            if ($user->isDirty('signup_persona')) {
                throw new LogicException('signup_persona is immutable after account creation.');
            }
        });
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function personas(): HasMany
    {
        return $this->hasMany(UserPersona::class);
    }

    public function personaHistory(): HasMany
    {
        return $this->hasMany(PersonaHistory::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(UserVerification::class);
    }

    public function ownedOrganizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'owner_user_id');
    }

    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot(['role_id', 'job_title', 'status', 'permissions_json', 'joined_at'])
            ->withTimestamps();
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'created_by_user_id');
    }

    public function savedProperties(): HasMany
    {
        return $this->hasMany(SavedProperty::class);
    }

    public function buyerRequirements(): HasMany
    {
        return $this->hasMany(BuyerRequirement::class);
    }

    public function buyerLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'buyer_user_id');
    }

    public function agentAssignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_agent_id');
    }

    public function agentProfile(): HasOne
    {
        return $this->hasOne(AgentProfile::class);
    }

    public function agentCustomers(): HasMany
    {
        return $this->hasMany(AgentCustomer::class, 'agent_user_id');
    }

    public function sellerAgentRelationships(): HasMany
    {
        return $this->hasMany(SellerAgentRelationship::class, 'agent_user_id');
    }

    public function commissionAgreements(): HasMany
    {
        return $this->hasMany(CommissionAgreement::class, 'agent_user_id');
    }

    public function agentDeals(): HasMany
    {
        return $this->hasMany(Deal::class, 'agent_user_id');
    }

    public function buyerDeals(): HasMany
    {
        return $this->hasMany(Deal::class, 'buyer_user_id');
    }

    public function commissionLedgerEntries(): HasMany
    {
        return $this->hasMany(CommissionLedger::class, 'agent_user_id');
    }

    public function adCampaigns(): HasMany
    {
        return $this->hasMany(AdCampaign::class, 'advertiser_user_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function hasActivePersona(string $persona): bool
    {
        return $this->personas()
            ->where('persona', $persona)
            ->where('status', 'active')
            ->exists();
    }
}
