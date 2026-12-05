<?php

namespace Tests\Feature;

use App\Models\BusinessTransaction;
use App\Models\FeatureFlag;
use App\Models\GtmConfiguration;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Modules\Admin\Services\TransactionGovernanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SuperAdminControlTowerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_dashboard_chart_api_and_csv_export_work(): void
    {
        $admin = User::where('is_platform_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/dashboard?range=30d')
            ->assertStatus(200)
            ->assertSee('Platform Intelligence Control Tower');

        $this->actingAs($admin)
            ->getJson('/admin/api/charts?range=7d')
            ->assertStatus(200)
            ->assertJsonStructure(['filters', 'charts' => ['registrations', 'personas', 'crm_funnel', 'finance', 'native_ads', 'system_health']]);

        $this->actingAs($admin)
            ->get('/admin/api/export?range=30d')
            ->assertStatus(200);
    }

    public function test_blocking_user_revokes_sessions_and_blocks_login(): void
    {
        $admin = User::where('is_platform_admin', true)->firstOrFail();
        $buyer = User::where('email', 'buyer@findmyproperties.xyz')->firstOrFail();

        DB::table('sessions')->insert([
            'id' => 'test-session-'.$buyer->id,
            'user_id' => $buyer->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'a:0:{}',
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $buyer), [
                'status' => 'blocked',
                'reason' => 'Fraudulent listing attempt',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $buyer->id, 'status' => 'blocked']);
        $this->assertDatabaseMissing('sessions', ['id' => 'test-session-'.$buyer->id]);
        $this->assertDatabaseHas('user_status_history', [
            'user_id' => $buyer->id,
            'to_status' => 'blocked',
            'sessions_revoked' => true,
        ]);

        auth()->logout();

        $this->post(route('login.store'), [
            'login' => $buyer->email,
            'password' => 'password',
        ])->assertSessionHasErrors('login');
    }

    public function test_transaction_reversal_is_atomic_immutable_and_prevents_duplicates(): void
    {
        $admin = User::where('is_platform_admin', true)->firstOrFail();
        $txService = app(TransactionGovernanceService::class);

        $tx = $txService->recordTransaction([
            'transaction_type' => 'subscription_payment',
            'source_module' => 'billing',
            'user_id' => $admin->id,
            'amount' => 2500.00,
            'direction' => 'credit',
            'reason' => 'Test subscription charge',
        ], $admin, 'idem-key-test-001');

        // Idempotency check
        $txSame = $txService->recordTransaction([
            'transaction_type' => 'subscription_payment',
            'source_module' => 'billing',
            'amount' => 2500.00,
        ], $admin, 'idem-key-test-001');
        $this->assertSame($tx->id, $txSame->id);

        // Reverse via Super Admin endpoint
        $this->actingAs($admin)
            ->post(route('admin.transactions.reverse', $tx), [
                'reason' => 'Customer requested refund within 24h',
            ])
            ->assertRedirect();

        $tx->refresh();
        $this->assertSame('reversed', $tx->status);
        $this->assertNotNull($tx->reversal_transaction_id);

        // Duplicate reversal must fail
        $this->expectException(ValidationException::class);
        $txService->reverseTransaction($tx, 'Duplicate attempt', $admin);
    }

    public function test_dynamic_settings_versioning_script_blocking_and_gtm_validation(): void
    {
        $admin = User::where('is_platform_admin', true)->firstOrFail();
        $setting = PlatformSetting::where('key', 'lead_sla_hours')->firstOrFail();
        $flag = FeatureFlag::firstOrFail();
        $gtm = GtmConfiguration::where('environment', 'production')->firstOrFail();

        // Reject raw <script> injection
        $this->actingAs($admin)
            ->patch(route('admin.settings.update', $setting), [
                'value' => '<script>alert(1)</script>',
            ])
            ->assertSessionHasErrors('value');

        // Valid update creates version
        $this->actingAs($admin)
            ->patch(route('admin.settings.update', $setting), [
                'value' => '6',
                'reason' => 'Updated SLA target',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('platform_settings', ['id' => $setting->id, 'value' => '6']);
        $this->actingAs($admin)->patch(route('admin.feature-flags.toggle', $flag))->assertRedirect();

        // GTM validation
        $this->actingAs($admin)
            ->patch(route('admin.gtm.update', $gtm), [
                'container_id' => 'INVALID-ID',
            ])
            ->assertSessionHasErrors('container_id');

        $this->actingAs($admin)
            ->patch(route('admin.gtm.update', $gtm), [
                'is_enabled' => '1',
                'container_id' => 'GTM-ABC1234',
                'domain_mapping' => 'findmyproperties.xyz',
                'consent_required' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('gtm_configurations', [
            'id' => $gtm->id,
            'container_id' => 'GTM-ABC1234',
            'is_enabled' => true,
        ]);

        // Admin can edit user name/persona and update Terms of Use
        $buyer = User::where('email', 'buyer@findmyproperties.xyz')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.users.update', $buyer), [
                'name' => 'Farhana Yasmin Updated',
                'email' => $buyer->email,
                'phone' => $buyer->phone,
                'active_persona' => 'buyer',
                'preferred_locale' => 'bn',
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $buyer->id, 'name' => 'Farhana Yasmin Updated']);

        $this->actingAs($admin)
            ->patch(route('admin.users.terms.update'), [
                'terms_of_use' => 'Updated official FindMyProperties.xyz Terms of Use for all users.',
                'reason' => 'Annual policy update',
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('platform_settings', [
            'key' => 'terms_of_use',
            'value' => 'Updated official FindMyProperties.xyz Terms of Use for all users.',
        ]);

        // Login triggers email delivery audit log
        auth()->logout();
        $this->post(route('login.store'), [
            'login' => $buyer->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $buyer->id,
            'action' => 'email.sent',
        ]);
    }
}
