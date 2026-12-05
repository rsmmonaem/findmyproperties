<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Services;

use App\Models\AnalyticsEvent;
use App\Models\CrmPipelineStage;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadAttribution;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PropertyEnquiryService
{
    /**
     * Persist a buyer enquiry directly into the Seller Organization's CRM as a Lead + LeadActivity.
     *
     * @param  array<string, mixed>  $data
     */
    public function createLeadFromEnquiry(
        Property $property,
        array $data,
        ?User $buyerUser = null,
        ?string $landingPage = null,
        ?string $referrerUrl = null,
    ): Lead {
        return DB::transaction(function () use ($property, $data, $buyerUser, $landingPage, $referrerUrl): Lead {
            $stage = $this->resolveDefaultStage($property->organization_id);
            $assignee = $this->pickRoundRobinMember($property->organization_id);

            $existingLead = Lead::query()
                ->where('organization_id', $property->organization_id)
                ->where('property_id', $property->id)
                ->where('customer_phone', $data['customer_phone'])
                ->where('status', 'open')
                ->first();

            if ($existingLead) {
                $existingLead->update([
                    'message' => $data['message'] ?: $existingLead->message,
                    'customer_email' => $data['customer_email'] ?? $existingLead->customer_email,
                    'preferred_contact' => $data['preferred_contact'] ?? $existingLead->preferred_contact,
                    'next_follow_up_at' => now()->addHours(2),
                ]);

                LeadActivity::create([
                    'lead_id' => $existingLead->id,
                    'organization_id' => $property->organization_id,
                    'actor_user_id' => $buyerUser?->id,
                    'type' => 'enquiry_received',
                    'payload' => [
                        'source' => 'property_enquiry',
                        'property_ref' => $property->reference_code,
                        'preferred_contact' => $data['preferred_contact'] ?? 'phone',
                        'repeat_enquiry' => true,
                    ],
                    'created_at' => now(),
                ]);

                $property->increment('enquiries_count');
                $this->recordLeadAnalytics($existingLead, $property, $buyerUser);

                return $existingLead;
            }

            $lead = Lead::create([
                'organization_id' => $property->organization_id,
                'property_id' => $property->id,
                'buyer_user_id' => $buyerUser?->id,
                'assigned_employee_id' => $assignee?->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'message' => $data['message'] ?? null,
                'preferred_contact' => $data['preferred_contact'] ?? 'phone',
                'source' => 'property_enquiry',
                'stage_id' => $stage->id,
                'priority' => $property->asking_price >= 30_000_000 ? 'high' : 'medium',
                'estimated_budget' => $property->asking_price,
                'next_follow_up_at' => now()->addHours(2),
                'utm_source' => $data['utm_source'] ?? null,
                'utm_medium' => $data['utm_medium'] ?? null,
                'utm_campaign' => $data['utm_campaign'] ?? null,
                'utm_content' => $data['utm_content'] ?? null,
                'utm_term' => $data['utm_term'] ?? null,
                'consent_given' => (bool) ($data['consent_given'] ?? true),
                'consent_given_at' => now(),
                'status' => 'open',
            ]);

            LeadAttribution::create([
                'lead_id' => $lead->id,
                'utm_source' => $data['utm_source'] ?? null,
                'utm_medium' => $data['utm_medium'] ?? null,
                'utm_campaign' => $data['utm_campaign'] ?? null,
                'utm_term' => $data['utm_term'] ?? null,
                'utm_content' => $data['utm_content'] ?? null,
                'landing_page' => $landingPage ? mb_substr($landingPage, 0, 255) : null,
                'referrer_url' => $referrerUrl ? mb_substr($referrerUrl, 0, 255) : null,
                'first_touch' => array_filter([
                    'utm_source' => $data['utm_source'] ?? null,
                    'utm_medium' => $data['utm_medium'] ?? null,
                    'utm_campaign' => $data['utm_campaign'] ?? null,
                ]),
                'last_touch' => [
                    'channel' => 'property_detail_form',
                    'recorded_at' => now()->toIso8601String(),
                ],
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'organization_id' => $property->organization_id,
                'actor_user_id' => $buyerUser?->id,
                'type' => 'enquiry_received',
                'payload' => [
                    'source' => 'property_enquiry',
                    'property_ref' => $property->reference_code,
                    'preferred_contact' => $lead->preferred_contact,
                    'assigned_employee_id' => $assignee?->id,
                ],
                'created_at' => now(),
            ]);

            $property->increment('enquiries_count');
            $this->recordLeadAnalytics($lead, $property, $buyerUser);

            return $lead;
        });
    }

    /**
     * Handle Home Page Appraisal & Boost callback request without mock responses.
     *
     * @param  array{phone: string, property_summary: string}  $data
     */
    public function createAppraisalRequest(array $data, ?User $user = null): ?Lead
    {
        $organization = Organization::query()
            ->where('status', 'active')
            ->orderByDesc('verification_status')
            ->orderBy('created_at')
            ->first();

        if (! $organization) {
            AnalyticsEvent::create([
                'user_id' => $user?->id,
                'session_id' => session()->getId() ?: null,
                'event_name' => 'contact_form_submitted',
                'active_persona' => $user?->active_persona,
                'route_name' => 'marketplace.appraisal',
                'properties' => ['source' => 'home_appraisal_banner'],
                'created_at' => now(),
            ]);

            return null;
        }

        return DB::transaction(function () use ($organization, $data, $user): Lead {
            $stage = $this->resolveDefaultStage($organization->id);
            $assignee = $this->pickRoundRobinMember($organization->id);

            $lead = Lead::create([
                'organization_id' => $organization->id,
                'property_id' => null,
                'buyer_user_id' => $user?->id,
                'assigned_employee_id' => $assignee?->id,
                'customer_name' => $user?->name ?? 'Seller Appraisal Lead',
                'customer_phone' => $data['phone'],
                'customer_email' => $user?->email,
                'message' => 'Boost & Valuation Request: '.$data['property_summary'],
                'preferred_contact' => 'whatsapp',
                'source' => 'callback_request',
                'stage_id' => $stage->id,
                'priority' => 'high',
                'next_follow_up_at' => now()->addMinutes(30),
                'consent_given' => true,
                'consent_given_at' => now(),
                'status' => 'open',
            ]);

            LeadActivity::create([
                'lead_id' => $lead->id,
                'organization_id' => $organization->id,
                'actor_user_id' => $user?->id,
                'type' => 'callback_requested',
                'payload' => ['channel' => 'home_appraisal_banner'],
                'created_at' => now(),
            ]);

            return $lead;
        });
    }

    private function resolveDefaultStage(string $organizationId): CrmPipelineStage
    {
        $stage = CrmPipelineStage::query()
            ->where(function ($query) use ($organizationId): void {
                $query->where('organization_id', $organizationId)
                    ->orWhereNull('organization_id');
            })
            ->orderByRaw('CASE WHEN organization_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->first();

        if ($stage) {
            return $stage;
        }

        return CrmPipelineStage::create([
            'organization_id' => null,
            'name' => 'New',
            'slug' => 'new',
            'color_hex' => '#00A859',
            'sort_order' => 1,
            'is_default' => true,
            'is_terminal' => false,
            'is_won' => false,
        ]);
    }

    private function pickRoundRobinMember(string $organizationId): ?OrganizationMember
    {
        return OrganizationMember::query()
            ->forOrganization($organizationId)
            ->where('status', 'active')
            ->where('receives_round_robin_leads', true)
            ->withCount(['assignedLeads' => fn ($q) => $q->where('status', 'open')])
            ->orderBy('assigned_leads_count')
            ->orderBy('joined_at')
            ->first();
    }

    private function recordLeadAnalytics(Lead $lead, Property $property, ?User $user): void
    {
        AnalyticsEvent::create([
            'user_id' => $user?->id,
            'session_id' => session()->getId() ?: null,
            'event_name' => 'lead_created',
            'active_persona' => $user?->active_persona,
            'route_name' => 'listings.enquire',
            'utm_source' => $lead->utm_source,
            'utm_medium' => $lead->utm_medium,
            'utm_campaign' => $lead->utm_campaign,
            'properties' => [
                'lead_id' => $lead->id,
                'property_id' => $property->id,
                'organization_id' => $property->organization_id,
                'source' => $lead->source,
            ],
            'created_at' => now(),
        ]);
    }
}
