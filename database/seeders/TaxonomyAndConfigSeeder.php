<?php

namespace Database\Seeders;

use App\Models\AdPlacement;
use App\Models\CrmPipelineStage;
use App\Models\OrganizationPermission;
use App\Models\OrganizationRole;
use App\Models\PropertyCategory;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class TaxonomyAndConfigSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPropertyCategories();
        $this->seedCrmPipelineStages();
        $this->seedOrganizationRolesAndPermissions();
        $this->seedSubscriptionPlans();
        $this->seedAdPlacements();
    }

    private function seedPropertyCategories(): void
    {
        $categories = [
            // Residential
            ['slug' => 'apartment-flat', 'group_type' => 'residential', 'name_en' => 'Apartment / Flat', 'name_bn' => 'ফ্ল্যাট / অ্যাপার্টমেন্ট', 'icon' => 'apartment', 'sort' => 1],
            ['slug' => 'independent-house', 'group_type' => 'residential', 'name_en' => 'Independent House', 'name_bn' => 'স্বতন্ত্র বাড়ি', 'icon' => 'house', 'sort' => 2],
            ['slug' => 'duplex', 'group_type' => 'residential', 'name_en' => 'Duplex Home', 'name_bn' => 'ডুপ্লেক্স হোম', 'icon' => 'villa', 'sort' => 3],
            ['slug' => 'land-sharing-flat', 'group_type' => 'residential', 'name_en' => 'Land Sharing Flat', 'name_bn' => 'ল্যান্ড শেয়ারিং ফ্ল্যাট', 'icon' => 'domain_add', 'sort' => 4],
            ['slug' => 'studio-apartment', 'group_type' => 'residential', 'name_en' => 'Studio Apartment', 'name_bn' => 'স্টুডিও অ্যাপার্টমেন্ট', 'icon' => 'single_bed', 'sort' => 5],
            ['slug' => 'sublet-room', 'group_type' => 'residential', 'name_en' => 'Sublet / Room', 'name_bn' => 'সাবলেট / রুম', 'icon' => 'bedroom_child', 'sort' => 6],
            ['slug' => 'villa', 'group_type' => 'residential', 'name_en' => 'Villa', 'name_bn' => 'ভিলা', 'icon' => 'holiday_village', 'sort' => 7],
            ['slug' => 'penthouse', 'group_type' => 'residential', 'name_en' => 'Penthouse', 'name_bn' => 'পেন্টহাউস', 'icon' => 'roofing', 'sort' => 8],

            // Commercial
            ['slug' => 'office-space', 'group_type' => 'commercial', 'name_en' => 'Office Space', 'name_bn' => 'অফিস স্পেস', 'icon' => 'corporate_fare', 'sort' => 9],
            ['slug' => 'industrial-space', 'group_type' => 'commercial', 'name_en' => 'Industrial Space', 'name_bn' => 'ইন্ডাস্ট্রিয়াল স্পেস', 'icon' => 'factory', 'sort' => 10],
            ['slug' => 'shop-showroom', 'group_type' => 'commercial', 'name_en' => 'Shop / Showroom', 'name_bn' => 'দোকান / শোরুম', 'icon' => 'storefront', 'sort' => 11],
            ['slug' => 'warehouse', 'group_type' => 'commercial', 'name_en' => 'Warehouse', 'name_bn' => 'গুদামঘর / ওয়্যারহাউস', 'icon' => 'warehouse', 'sort' => 12],

            // Land / Plot
            ['slug' => 'residential-plot', 'group_type' => 'land', 'name_en' => 'Residential Plot', 'name_bn' => 'আবাসিক প্লট', 'icon' => 'landscape', 'sort' => 13],
            ['slug' => 'commercial-plot', 'group_type' => 'land', 'name_en' => 'Commercial Plot', 'name_bn' => 'বাণিজ্যিক প্লট', 'icon' => 'grid_on', 'sort' => 14],
            ['slug' => 'agriculture-plot', 'group_type' => 'land', 'name_en' => 'Agriculture Plot', 'name_bn' => 'কৃষি জমি / প্লট', 'icon' => 'agriculture', 'sort' => 15],
            ['slug' => 'commercial-land', 'group_type' => 'land', 'name_en' => 'Commercial Land', 'name_bn' => 'বাণিজ্যিক জমি', 'icon' => 'map', 'sort' => 16],
        ];

        foreach ($categories as $cat) {
            PropertyCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'group_type' => $cat['group_type'],
                    'name_en' => $cat['name_en'],
                    'name_bn' => $cat['name_bn'],
                    'icon' => $cat['icon'],
                    'attribute_schema' => [
                        'amenities' => ['generator_backup', 'lift', 'cctv', 'intercom', 'titas_gas', 'parking'],
                    ],
                    'is_active' => true,
                    'sort_order' => $cat['sort'],
                ]
            );
        }
    }

    private function seedCrmPipelineStages(): void
    {
        $stages = [
            ['slug' => 'new', 'name' => 'New', 'color' => '#00A859', 'sort' => 1, 'default' => true, 'terminal' => false, 'won' => false],
            ['slug' => 'contact_pending', 'name' => 'Contact Pending', 'color' => '#F2A900', 'sort' => 2, 'default' => false, 'terminal' => false, 'won' => false],
            ['slug' => 'contacted', 'name' => 'Contacted', 'color' => '#0284C7', 'sort' => 3, 'default' => false, 'terminal' => false, 'won' => false],
            ['slug' => 'interested', 'name' => 'Interested', 'color' => '#16A34A', 'sort' => 4, 'default' => false, 'terminal' => false, 'won' => false],
            ['slug' => 'follow_up_required', 'name' => 'Follow-up Required', 'color' => '#D97706', 'sort' => 5, 'default' => false, 'terminal' => false, 'won' => false],
            ['slug' => 'meeting_scheduled', 'name' => 'Meeting Scheduled', 'color' => '#7C3AED', 'sort' => 6, 'default' => false, 'terminal' => false, 'won' => false],
            ['slug' => 'property_visit_scheduled', 'name' => 'Property Visit Scheduled', 'color' => '#2563EB', 'sort' => 7, 'default' => false, 'terminal' => false, 'won' => false],
            ['slug' => 'negotiation', 'name' => 'Negotiation', 'color' => '#EA580C', 'sort' => 8, 'default' => false, 'terminal' => false, 'won' => false],
            ['slug' => 'converted', 'name' => 'Converted', 'color' => '#006D38', 'sort' => 9, 'default' => false, 'terminal' => true, 'won' => true],
            ['slug' => 'lost', 'name' => 'Lost', 'color' => '#E01E26', 'sort' => 10, 'default' => false, 'terminal' => true, 'won' => false],
        ];

        foreach ($stages as $stage) {
            CrmPipelineStage::updateOrCreate(
                ['organization_id' => null, 'slug' => $stage['slug']],
                [
                    'name' => $stage['name'],
                    'color_hex' => $stage['color'],
                    'sort_order' => $stage['sort'],
                    'is_default' => $stage['default'],
                    'is_terminal' => $stage['terminal'],
                    'is_won' => $stage['won'],
                ]
            );
        }
    }

    private function seedOrganizationRolesAndPermissions(): void
    {
        $permissions = [
            ['key' => 'listings.view', 'group' => 'listings', 'label' => 'View Organization Listings'],
            ['key' => 'listings.create', 'group' => 'listings', 'label' => 'Create & Edit Listings'],
            ['key' => 'listings.publish', 'group' => 'listings', 'label' => 'Submit Listings for Publishing'],
            ['key' => 'leads.view_all', 'group' => 'leads', 'label' => 'View All Organization Leads'],
            ['key' => 'leads.view_assigned', 'group' => 'leads', 'label' => 'View Assigned Leads Only'],
            ['key' => 'leads.reassign', 'group' => 'leads', 'label' => 'Reassign Leads to Employees'],
            ['key' => 'calls.log', 'group' => 'calls', 'label' => 'Log Calls, Follow-ups & Visits'],
            ['key' => 'employees.manage', 'group' => 'employees', 'label' => 'Invite & Manage Employees'],
            ['key' => 'commissions.approve', 'group' => 'commissions', 'label' => 'Create & Approve Agent Commissions'],
            ['key' => 'ads.manage', 'group' => 'ads', 'label' => 'Create & Manage Native Ad Campaigns'],
            ['key' => 'reports.view', 'group' => 'reports', 'label' => 'View Organization CRM Reports'],
        ];

        $permissionModels = [];
        foreach ($permissions as $perm) {
            $permissionModels[$perm['key']] = OrganizationPermission::updateOrCreate(
                ['key' => $perm['key']],
                ['group' => $perm['group'], 'label' => $perm['label']]
            );
        }

        $roles = [
            'org_owner' => [
                'name' => 'Org Owner',
                'description' => 'Full control over organization properties, CRM leads, employees, commissions, and native ads.',
                'permissions' => array_keys($permissionModels),
            ],
            'org_manager' => [
                'name' => 'Org Manager',
                'description' => 'Manage listings, view and reassign all leads, oversee sales team KPIs.',
                'permissions' => ['listings.view', 'listings.create', 'listings.publish', 'leads.view_all', 'leads.reassign', 'calls.log', 'ads.manage', 'reports.view'],
            ],
            'sales_executive' => [
                'name' => 'Sales Executive',
                'description' => 'Manage assigned leads, log Today/Pending/Overdue call tasks, and schedule property visits.',
                'permissions' => ['listings.view', 'leads.view_assigned', 'calls.log'],
            ],
            'viewer' => [
                'name' => 'Viewer',
                'description' => 'Read-only access to organization listings and summary reports.',
                'permissions' => ['listings.view', 'reports.view'],
            ],
        ];

        foreach ($roles as $slug => $roleData) {
            $role = OrganizationRole::updateOrCreate(
                ['organization_id' => null, 'slug' => $slug],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                    'permissions_json' => $roleData['permissions'],
                    'is_system' => true,
                ]
            );

            $role->permissions()->sync(
                collect($roleData['permissions'])->map(fn (string $key) => $permissionModels[$key]->id)->all()
            );
        }
    }

    private function seedSubscriptionPlans(): void
    {
        $plans = [
            [
                'slug' => 'starter-free',
                'name' => 'Starter Free',
                'target_persona' => 'seller',
                'monthly' => 0,
                'yearly' => 0,
                'max_listings' => 3,
                'max_employees' => 1,
                'ad_credits' => 0,
                'features' => ['Up to 3 verified listings', 'Personal Seller CRM', 'Basic Call & Follow-up Queue', 'Direct Buyer Enquiries'],
                'sort' => 1,
            ],
            [
                'slug' => 'seller-crm-pro',
                'name' => 'Seller CRM Pro',
                'target_persona' => 'seller',
                'monthly' => 4990,
                'yearly' => 49900,
                'max_listings' => 50,
                'max_employees' => 10,
                'ad_credits' => 2000,
                'features' => ['Up to 50 active listings', '10 Sales Employee seats', 'Kanban + Table Lead Pipeline', 'Round-Robin Lead Assignment', '৳2,000 Monthly Native Ad Credits'],
                'sort' => 2,
            ],
            [
                'slug' => 'developer-enterprise',
                'name' => 'Developer Enterprise',
                'target_persona' => 'seller',
                'monthly' => 19990,
                'yearly' => 199900,
                'max_listings' => null,
                'max_employees' => 100,
                'ad_credits' => 12000,
                'features' => ['Unlimited Project & Unit Listings', '100 Sales & Manager Seats', 'Custom Pipeline & RBAC Roles', 'Agent Commission Network', 'Hero Billboard Native Ad Priority'],
                'sort' => 3,
            ],
            [
                'slug' => 'agent-pro',
                'name' => 'Agent Pro',
                'target_persona' => 'agent',
                'monthly' => 2990,
                'yearly' => 29900,
                'max_listings' => 30,
                'max_employees' => 1,
                'ad_credits' => 1500,
                'features' => ['Verified Broker Badge', 'Private Client CRM (Unlimited)', 'Smart Buyer Requirement Matching', 'Digital Seller Commission Agreements', 'Auditable Commission Ledger'],
                'sort' => 4,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                [
                    'name' => $plan['name'],
                    'target_persona' => $plan['target_persona'],
                    'price_monthly_bdt' => $plan['monthly'],
                    'price_yearly_bdt' => $plan['yearly'],
                    'max_listings' => $plan['max_listings'],
                    'max_employees' => $plan['max_employees'],
                    'monthly_ad_credits_bdt' => $plan['ad_credits'],
                    'features_json' => $plan['features'],
                    'is_active' => true,
                    'sort_order' => $plan['sort'],
                ]
            );
        }
    }

    private function seedAdPlacements(): void
    {
        $placements = [
            ['key' => 'hero_spotlight', 'name' => 'Homepage Hero Architectural Spotlight', 'ad_type' => 'featured_property', 'max_slots' => 2, 'daily_price' => 3500],
            ['key' => 'homepage_featured_grid', 'name' => 'Homepage Exclusive Collection Boost', 'ad_type' => 'sponsored_property', 'max_slots' => 4, 'daily_price' => 1800],
            ['key' => 'search_feed_top', 'name' => 'Search Results Top Sponsored Slot', 'ad_type' => 'sponsored_property', 'max_slots' => 3, 'daily_price' => 2200],
            ['key' => 'search_feed_inline', 'name' => 'Search Results Inline Native Card', 'ad_type' => 'promoted_seller', 'max_slots' => 4, 'daily_price' => 1200],
            ['key' => 'detail_sidebar', 'name' => 'Property Detail Sidebar Featured', 'ad_type' => 'sponsored_agent', 'max_slots' => 3, 'daily_price' => 950],
        ];

        foreach ($placements as $placement) {
            AdPlacement::updateOrCreate(
                ['key' => $placement['key']],
                [
                    'name' => $placement['name'],
                    'ad_type' => $placement['ad_type'],
                    'max_slots' => $placement['max_slots'],
                    'daily_base_price_bdt' => $placement['daily_price'],
                    'is_active' => true,
                ]
            );
        }
    }
}
