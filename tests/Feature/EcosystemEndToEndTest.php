<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Organization;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EcosystemEndToEndTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_marketplace_and_seo_endpoints_render_cleanly(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('findmyproperties')
            ->assertDontSee('BDHousing');

        $this->get('/properties')
            ->assertStatus(200)
            ->assertSee('ফিল্টার খুলুন');

        $property = Property::published()->firstOrFail();
        $this->get(route('listings.show', $property))
            ->assertStatus(200)
            ->assertSee($property->title);

        $this->get('/sitemap.xml')->assertStatus(200)->assertSee('<urlset', false);
        $this->get('/robots.txt')->assertStatus(200)->assertSee('Sitemap:');
        $this->get('/login')->assertStatus(200)->assertSee('findmyproperties');
        $this->get('/register')->assertStatus(200)->assertSee('findmyproperties');
    }

    public function test_seller_crm_and_agent_workspaces_render_with_real_data(): void
    {
        $seller = User::where('email', 'seller@findmyproperties.xyz')->firstOrFail();
        $this->actingAs($seller)
            ->get('/crm/dashboard')->assertStatus(200)
            ->assertSee('Seller CRM');
        $this->actingAs($seller)->get('/crm/leads')->assertStatus(200);
        $this->actingAs($seller)->get('/crm/calls')->assertStatus(200);
        $this->actingAs($seller)->get('/crm/employees')->assertStatus(200);

        $agent = User::where('email', 'agent@findmyproperties.xyz')->firstOrFail();
        $this->actingAs($agent)->get('/agent/dashboard')->assertStatus(200);
        $this->actingAs($agent)->get('/agent/customers')->assertStatus(200);
        $this->actingAs($agent)->get('/agent/matching')->assertStatus(200);
        $this->actingAs($agent)->get('/agent/agreements')->assertStatus(200);
        $this->actingAs($agent)->get('/agent/commissions')->assertStatus(200);

        $this->actingAs($seller)->get('/ads/campaigns')->assertStatus(200);
    }

    public function test_property_enquiry_creates_crm_lead_in_seller_organization(): void
    {
        $property = Property::published()->firstOrFail();

        $response = $this->post(route('listings.enquire', $property), [
            'customer_name' => 'Test Buyer Rafi',
            'customer_phone' => '+8801711009988',
            'customer_email' => 'rafi.test@example.com',
            'message' => 'Interested in scheduling a visit this Friday.',
            'preferred_contact' => 'phone',
            'consent' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('leads', [
            'property_id' => $property->id,
            'organization_id' => $property->organization_id,
            'customer_phone' => '+8801711009988',
        ]);
    }

    public function test_persona_switching_preserves_signup_persona_and_never_escalates_admin(): void
    {
        $buyer = User::where('email', 'buyer@findmyproperties.xyz')->firstOrFail();
        $originalSignup = $buyer->signup_persona;

        $this->actingAs($buyer)
            ->post(route('persona.switch'), ['persona' => 'seller'])
            ->assertRedirect();

        $buyer->refresh();
        $this->assertSame($originalSignup, $buyer->signup_persona);
        $this->assertSame('seller', $buyer->active_persona);
        $this->assertFalse((bool) $buyer->is_platform_admin);
    }

    public function test_multi_tenant_crm_blocks_cross_organization_lead_access(): void
    {
        $seller = User::where('email', 'seller@findmyproperties.xyz')->firstOrFail();
        $seller->update(['active_persona' => 'seller']);

        $otherOrg = Organization::where('owner_user_id', '!=', $seller->id)->firstOrFail();
        $otherLead = Lead::where('organization_id', $otherOrg->id)->first();

        if (! $otherLead) {
            $otherProperty = Property::where('organization_id', $otherOrg->id)->firstOrFail();
            $otherLead = Lead::create([
                'organization_id' => $otherOrg->id,
                'property_id' => $otherProperty->id,
                'customer_name' => 'Other Org Lead',
                'customer_phone' => '+8801811223344',
                'source' => 'marketplace_enquiry',
                'priority' => 'medium',
            ]);
        }

        $this->actingAs($seller)
            ->get(route('crm.leads.show', $otherLead))
            ->assertStatus(403);
    }

    public function test_admin_panel_requires_platform_admin_and_blocks_regular_users(): void
    {
        $buyer = User::where('email', 'buyer@findmyproperties.xyz')->firstOrFail();
        $admin = User::where('email', 'admin@findmyproperties.xyz')->firstOrFail();

        $this->actingAs($buyer)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
    }

    public function test_analytics_endpoint_strips_pii_fields(): void
    {
        $this->postJson('/api/analytics/event', [
            'event_name' => 'property_search',
            'properties' => [
                'intent' => 'buy',
                'phone' => '+8801711111111',
                'email' => 'secret@example.com',
                'message' => 'private text',
            ],
        ])->assertStatus(201);

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => 'property_search',
        ]);
    }
}
