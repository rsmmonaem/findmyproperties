<?php

namespace App\Modules\Agents\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CommissionAgreement;
use App\Models\Organization;
use App\Models\PlatformNotification;
use App\Models\Property;
use App\Models\SellerAgentRelationship;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgentAgreementController extends Controller
{
    public function index(Request $request): View
    {
        $agent = $request->user();

        $relationships = SellerAgentRelationship::query()
            ->where('agent_user_id', $agent->id)
            ->with(['organization', 'approver'])
            ->latest()
            ->get();

        $agreements = CommissionAgreement::query()
            ->where('agent_user_id', $agent->id)
            ->with(['organization', 'property', 'signedBySeller'])
            ->latest()
            ->get();

        $organizations = Organization::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'verification_status']);

        $properties = Property::published()
            ->with(['organization', 'area'])
            ->orderBy('title')
            ->get(['id', 'reference_code', 'title', 'organization_id', 'area_id']);

        return view('agent.agreements.index', [
            'relationships' => $relationships,
            'agreements' => $agreements,
            'organizations' => $organizations,
            'properties' => $properties,
        ]);
    }

    public function storeRelationship(Request $request): RedirectResponse
    {
        $agent = $request->user();

        $validated = $request->validate([
            'organization_id' => ['required', 'uuid', Rule::exists('organizations', 'id')],
            'can_publish_listings' => ['nullable', 'boolean'],
            'can_receive_leads' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $organization = Organization::where('status', 'active')->findOrFail($validated['organization_id']);

        $relationship = SellerAgentRelationship::updateOrCreate(
            [
                'organization_id' => $organization->id,
                'agent_user_id' => $agent->id,
            ],
            [
                'status' => 'pending',
                'can_publish_listings' => (bool) ($validated['can_publish_listings'] ?? false),
                'can_receive_leads' => (bool) ($validated['can_receive_leads'] ?? true),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        PlatformNotification::create([
            'type' => 'App\\Notifications\\AgentPartnershipRequestedNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $organization->owner_user_id,
            'organization_id' => $organization->id,
            'channel' => 'in_app',
            'data' => [
                'title' => 'Agent Partnership Request: '.$agent->name,
                'body' => 'Requested broker collaboration with '.$organization->name.'.',
                'action_url' => route('crm.commissions.index'),
            ],
        ]);

        return back()->with('status', "Partnership request submitted to {$organization->name} ({$relationship->status}).");
    }

    public function storeAgreement(Request $request): RedirectResponse
    {
        $agent = $request->user();

        $validated = $request->validate([
            'organization_id' => ['required', 'uuid', Rule::exists('organizations', 'id')],
            'property_id' => ['nullable', 'uuid', Rule::exists('properties', 'id')],
            'agreement_type' => ['required', 'string', Rule::in(['percentage', 'fixed', 'tiered'])],
            'rate_or_amount' => ['required', 'numeric', 'gt:0'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'terms_summary' => ['nullable', 'string', 'max:2000'],
        ]);

        $organization = Organization::where('status', 'active')->findOrFail($validated['organization_id']);
        if (! empty($validated['property_id'])) {
            $property = Property::findOrFail($validated['property_id']);
            if ($property->organization_id !== $organization->id) {
                return back()->withErrors(['property_id' => 'Selected property does not belong to the chosen seller organization.']);
            }
        }

        $relationship = SellerAgentRelationship::firstOrCreate(
            ['organization_id' => $organization->id, 'agent_user_id' => $agent->id],
            ['status' => 'pending', 'can_publish_listings' => false, 'can_receive_leads' => true]
        );

        do {
            $code = 'AGR-'.now()->format('Y').'-'.strtoupper(Str::random(4));
        } while (CommissionAgreement::where('agreement_code', $code)->exists());

        $agreement = CommissionAgreement::create([
            'agreement_code' => $code,
            'relationship_id' => $relationship->id,
            'organization_id' => $organization->id,
            'agent_user_id' => $agent->id,
            'property_id' => $validated['property_id'] ?? null,
            'agreement_type' => $validated['agreement_type'],
            'rate_or_amount' => $validated['rate_or_amount'],
            'currency' => 'BDT',
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'status' => 'pending',
            'terms_summary' => $validated['terms_summary'] ?? null,
        ]);

        PlatformNotification::create([
            'type' => 'App\\Notifications\\CommissionAgreementProposedNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $organization->owner_user_id,
            'organization_id' => $organization->id,
            'channel' => 'in_app',
            'data' => [
                'title' => "Agreement Proposed: {$agreement->agreement_code}",
                'body' => "{$agent->name} proposed a {$agreement->agreement_type} commission agreement.",
                'action_url' => route('crm.commissions.index'),
            ],
        ]);

        return back()->with('status', "Commission agreement {$agreement->agreement_code} proposed and awaiting Seller signature.");
    }
}
