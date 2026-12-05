<?php

namespace App\Modules\Organizations\Support;

use App\Models\AgentCustomer;
use App\Models\Appointment;
use App\Models\BuyerRequirement;
use App\Models\CallTask;
use App\Models\CommissionAgreement;
use App\Models\CommissionLedger;
use App\Models\Deal;
use App\Models\FollowUpTask;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Property;
use App\Models\SellerAgentRelationship;
use App\Modules\AgentCustomers\Policies\AgentCustomerPolicy;
use App\Modules\Agents\Policies\SellerAgentRelationshipPolicy;
use App\Modules\BuyerRequirements\Policies\BuyerRequirementPolicy;
use App\Modules\CallsFollowups\Policies\AppointmentPolicy;
use App\Modules\CallsFollowups\Policies\CallTaskPolicy;
use App\Modules\CallsFollowups\Policies\FollowUpTaskPolicy;
use App\Modules\Commissions\Policies\CommissionAgreementPolicy;
use App\Modules\Commissions\Policies\CommissionLedgerPolicy;
use App\Modules\Deals\Policies\DealPolicy;
use App\Modules\Employees\Policies\OrganizationMemberPolicy;
use App\Modules\Leads\Policies\LeadPolicy;
use App\Modules\Organizations\Policies\OrganizationPolicy;
use App\Modules\SellerCrm\Policies\PropertyPolicy;
use Illuminate\Support\Facades\Gate;

class WorkspacePolicyRegistrar
{
    /**
     * Register all workspace policies idempotently.
     */
    public static function register(): void
    {
        $policies = [
            Organization::class => OrganizationPolicy::class,
            Property::class => PropertyPolicy::class,
            Lead::class => LeadPolicy::class,
            CallTask::class => CallTaskPolicy::class,
            FollowUpTask::class => FollowUpTaskPolicy::class,
            Appointment::class => AppointmentPolicy::class,
            OrganizationMember::class => OrganizationMemberPolicy::class,
            AgentCustomer::class => AgentCustomerPolicy::class,
            BuyerRequirement::class => BuyerRequirementPolicy::class,
            SellerAgentRelationship::class => SellerAgentRelationshipPolicy::class,
            CommissionAgreement::class => CommissionAgreementPolicy::class,
            Deal::class => DealPolicy::class,
            CommissionLedger::class => CommissionLedgerPolicy::class,
        ];

        foreach ($policies as $model => $policy) {
            if (Gate::getPolicyFor($model) === null) {
                Gate::policy($model, $policy);
            }
        }
    }
}
