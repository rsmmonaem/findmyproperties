<?php

namespace Database\Seeders;

use App\Models\BusinessTransaction;
use App\Models\DashboardWidget;
use App\Models\FeatureFlag;
use App\Models\FinancialLedgerEntry;
use App\Models\GtmConfiguration;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SuperAdminControlTowerSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('is_platform_admin', true)->first();
        $seller = User::where('email', 'seller@findmyproperties.xyz')->first();
        $org = Organization::first();

        // 1. Admin Roles
        $roles = [
            ['name' => 'Super Admin', 'slug' => 'super_admin', 'description' => 'Full ecosystem governance & financial reversal authority'],
            ['name' => 'Platform Admin', 'slug' => 'platform_admin', 'description' => 'General platform operations and listing moderation'],
            ['name' => 'Finance Admin', 'slug' => 'finance_admin', 'description' => 'Transactions, commissions, and refund approvals'],
            ['name' => 'Moderation Admin', 'slug' => 'moderation_admin', 'description' => 'Listing, KYC, and report moderation'],
            ['name' => 'Advertisement Manager', 'slug' => 'ad_manager', 'description' => 'Native ad placements and campaign approvals'],
            ['name' => 'Support Admin', 'slug' => 'support_admin', 'description' => 'User status support and verification review'],
            ['name' => 'Analytics Viewer', 'slug' => 'analytics_viewer', 'description' => 'Read-only intelligence and traffic reporting'],
        ];

        foreach ($roles as $r) {
            DB::table('admin_roles')->updateOrInsert(
                ['slug' => $r['slug']],
                array_merge($r, ['id' => (string) Str::uuid(), 'is_system' => true, 'created_at' => now(), 'updated_at' => now()])
            );
        }

        // 2. Platform Settings
        $settings = [
            ['group' => 'general', 'key' => 'platform_name', 'value' => 'FindMyProperties.xyz', 'value_type' => 'string', 'is_public' => true],
            ['group' => 'general', 'key' => 'platform_domain', 'value' => 'https://findmyproperties.xyz', 'value_type' => 'string', 'is_public' => true],
            ['group' => 'general', 'key' => 'reporting_timezone', 'value' => 'Asia/Dhaka', 'value_type' => 'string', 'is_public' => false],
            ['group' => 'general', 'key' => 'default_currency', 'value' => 'BDT', 'value_type' => 'string', 'is_public' => true],
            ['group' => 'general', 'key' => 'maintenance_mode', 'value' => '0', 'value_type' => 'boolean', 'is_public' => true],
            ['group' => 'property', 'key' => 'listing_default_expiry_days', 'value' => '90', 'value_type' => 'integer', 'is_public' => false],
            ['group' => 'property', 'key' => 'require_listing_moderation', 'value' => '1', 'value_type' => 'boolean', 'is_public' => false],
            ['group' => 'crm', 'key' => 'lead_sla_hours', 'value' => '4', 'value_type' => 'integer', 'is_public' => false],
            ['group' => 'agent', 'key' => 'default_commission_rate_pct', 'value' => '1.0', 'value_type' => 'string', 'is_public' => false],
            ['group' => 'financial', 'key' => 'high_value_reversal_threshold_bdt', 'value' => '50000', 'value_type' => 'integer', 'is_public' => false],
            ['group' => 'advertising', 'key' => 'native_ads_enabled', 'value' => '1', 'value_type' => 'boolean', 'is_public' => true],
            ['group' => 'advertising', 'key' => 'default_frequency_cap_per_session', 'value' => '3', 'value_type' => 'integer', 'is_public' => false],
        ];

        foreach ($settings as $s) {
            PlatformSetting::updateOrCreate(
                ['key' => $s['key']],
                array_merge($s, ['updated_by' => $admin?->id])
            );
        }

        // 3. Feature Flags
        $flags = [
            ['key' => 'multi_persona_switching', 'name' => 'Multi-Persona Switching', 'description' => 'Allow users to switch between Buyer, Seller, and Agent personas', 'is_enabled' => true],
            ['key' => 'internal_native_ads', 'name' => 'Internal Native Advertising', 'description' => 'Enable internal marketplace Featured & Sponsored placements', 'is_enabled' => true],
            ['key' => 'ai_assistant_suggestions', 'name' => 'AI Assistant Suggestions', 'description' => 'Enable rule-based/LLM lead and listing quality suggestions', 'is_enabled' => true],
            ['key' => 'buyer_requirements_marketplace', 'name' => 'Buyer Requirements Discovery', 'description' => 'Allow buyers to publish requirements for agent matching', 'is_enabled' => true],
            ['key' => 'two_person_reversal_approval', 'name' => 'Two-Person High-Value Reversal', 'description' => 'Require secondary approval above high-value reversal threshold', 'is_enabled' => false],
        ];

        foreach ($flags as $f) {
            FeatureFlag::updateOrCreate(['key' => $f['key']], array_merge($f, ['updated_by' => $admin?->id]));
        }

        // 4. Dashboard Widgets Registry
        $widgets = [
            ['key' => 'registrations_trend', 'title' => 'User Registrations & Growth', 'category' => 'users', 'chart_type' => 'line', 'sort_order' => 1],
            ['key' => 'persona_distribution', 'title' => 'Buyer / Seller / Agent Distribution', 'category' => 'users', 'chart_type' => 'donut', 'sort_order' => 2],
            ['key' => 'property_status_breakdown', 'title' => 'Property Status & Intent Breakdown', 'category' => 'properties', 'chart_type' => 'bar', 'sort_order' => 3],
            ['key' => 'crm_lead_funnel', 'title' => 'CRM Lead Pipeline Funnel', 'category' => 'crm', 'chart_type' => 'bar', 'sort_order' => 4],
            ['key' => 'financial_revenue_vs_payable', 'title' => 'Platform Revenue vs Commission Payables', 'category' => 'finance', 'chart_type' => 'bar', 'sort_order' => 5],
            ['key' => 'native_ads_performance', 'title' => 'Native Ad Impressions & Clicks', 'category' => 'ads', 'chart_type' => 'line', 'sort_order' => 6],
        ];

        foreach ($widgets as $w) {
            DashboardWidget::updateOrCreate(['key' => $w['key']], $w);
        }

        // 5. GTM Configurations
        foreach (['local', 'staging', 'production'] as $env) {
            GtmConfiguration::updateOrCreate(
                ['environment' => $env],
                [
                    'is_enabled' => $env === 'production' && (bool) config('services.gtm.container_id'),
                    'container_id' => config('services.gtm.container_id') ?: null,
                    'domain_mapping' => $env === 'production' ? 'findmyproperties.xyz' : 'localhost',
                    'consent_required' => true,
                    'approved_events' => [
                        'page_view', 'property_view', 'property_search', 'property_saved',
                        'contact_form_submitted', 'lead_created', 'registration_completed',
                        'listing_published', 'persona_switched', 'ad_impression', 'ad_click',
                    ],
                    'updated_by' => $admin?->id,
                ]
            );
        }

        // 6. Seed Initial Business Transactions & Double-Entry Financial Ledger
        if ($org && $seller && BusinessTransaction::count() === 0) {
            $tx1 = BusinessTransaction::create([
                'reference' => 'TXN-SUB-2026-0001',
                'transaction_type' => 'subscription_payment',
                'source_module' => 'billing',
                'user_id' => $seller->id,
                'organization_id' => $org->id,
                'amount' => 4999.00,
                'currency' => 'BDT',
                'direction' => 'credit',
                'status' => 'succeeded',
                'initiated_by' => $seller->id,
                'approved_by' => $admin?->id,
                'provider_reference' => 'INV-SSL-9001',
                'reason' => 'Seller CRM Pro Monthly Subscription',
                'transacted_at' => now()->subDays(3),
            ]);

            FinancialLedgerEntry::create([
                'business_transaction_id' => $tx1->id,
                'account_code' => 'cash_clearing',
                'entry_type' => 'debit',
                'amount' => 4999.00,
                'currency' => 'BDT',
                'memo' => 'Subscription payment received',
            ]);
            FinancialLedgerEntry::create([
                'business_transaction_id' => $tx1->id,
                'account_code' => 'platform_revenue',
                'entry_type' => 'credit',
                'amount' => 4999.00,
                'currency' => 'BDT',
                'memo' => 'Seller CRM Pro revenue recognized',
            ]);

            $tx2 = BusinessTransaction::create([
                'reference' => 'TXN-ADS-2026-0002',
                'transaction_type' => 'native_ad_billing',
                'source_module' => 'native_ads',
                'user_id' => $seller->id,
                'organization_id' => $org->id,
                'amount' => 15000.00,
                'currency' => 'BDT',
                'direction' => 'credit',
                'status' => 'succeeded',
                'initiated_by' => $seller->id,
                'approved_by' => $admin?->id,
                'provider_reference' => 'ADS-PREPAID-102',
                'reason' => 'Featured Property Campaign Budget Allocation',
                'transacted_at' => now()->subDay(),
            ]);

            FinancialLedgerEntry::create([
                'business_transaction_id' => $tx2->id,
                'account_code' => 'cash_clearing',
                'entry_type' => 'debit',
                'amount' => 15000.00,
                'currency' => 'BDT',
                'memo' => 'Native ad campaign funding',
            ]);
            FinancialLedgerEntry::create([
                'business_transaction_id' => $tx2->id,
                'account_code' => 'platform_revenue',
                'entry_type' => 'credit',
                'amount' => 15000.00,
                'currency' => 'BDT',
                'memo' => 'Native advertising revenue',
            ]);
        }
    }
}
