<?php

namespace Database\Seeders;

use App\Models\AdCampaign;
use App\Models\AdClick;
use App\Models\AdCreative;
use App\Models\AdImpression;
use App\Models\AdPlacement;
use App\Models\AgentCustomer;
use App\Models\AgentProfile;
use App\Models\AnalyticsEvent;
use App\Models\Appointment;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\BuyerRequirement;
use App\Models\CallTask;
use App\Models\CommissionAgreement;
use App\Models\CommissionLedger;
use App\Models\ConsentRecord;
use App\Models\CrmPipelineStage;
use App\Models\Deal;
use App\Models\District;
use App\Models\FollowUpTask;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadAttribution;
use App\Models\ListingStatusHistory;
use App\Models\Locality;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationRole;
use App\Models\PersonaHistory;
use App\Models\PlatformNotification;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyCategory;
use App\Models\PropertyDocument;
use App\Models\PropertyLocation;
use App\Models\PropertyMedia;
use App\Models\ReportComplaint;
use App\Models\SavedProperty;
use App\Models\SecurityEvent;
use App\Models\SellerAgentRelationship;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserPersona;
use App\Models\UserProfile;
use App\Models\UserVerification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoEcosystemSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Demo Users
        $admin = $this->upsertUser([
            'email' => 'admin@findmyproperties.xyz',
            'phone' => '+8801700000001',
            'name' => 'Tariqul Islam (Platform Admin)',
            'signup_persona' => 'buyer',
            'active_persona' => 'buyer',
            'locale' => 'en',
            'password' => $password,
        ], true, 'super_admin');

        $sellerOwner = $this->upsertUser([
            'email' => 'seller@findmyproperties.xyz',
            'phone' => '+8801711100002',
            'name' => 'Mahmudul Hasan (Concord Grand Heights)',
            'signup_persona' => 'seller',
            'active_persona' => 'seller',
            'locale' => 'bn',
            'password' => $password,
        ]);

        $employee = $this->upsertUser([
            'email' => 'employee@findmyproperties.xyz',
            'phone' => '+8801711100003',
            'name' => 'Nusrat Jahan (Senior Sales Exec)',
            'signup_persona' => 'seller',
            'active_persona' => 'seller',
            'locale' => 'en',
            'password' => $password,
        ]);

        $employeeTwo = $this->upsertUser([
            'email' => 'tanvir.sales@findmyproperties.xyz',
            'phone' => '+8801711100004',
            'name' => 'Tanvir Rahman (CRM Manager)',
            'signup_persona' => 'seller',
            'active_persona' => 'seller',
            'locale' => 'en',
            'password' => $password,
        ]);

        $agent = $this->upsertUser([
            'email' => 'agent@findmyproperties.xyz',
            'phone' => '+8801711100005',
            'name' => 'Rafiqul Alam (Licensed Broker)',
            'signup_persona' => 'agent',
            'active_persona' => 'agent',
            'locale' => 'en',
            'password' => $password,
        ]);

        $buyer = $this->upsertUser([
            'email' => 'buyer@findmyproperties.xyz',
            'phone' => '+8801711100006',
            'name' => 'Farhana Yasmin',
            'signup_persona' => 'buyer',
            'active_persona' => 'buyer',
            'locale' => 'bn',
            'password' => $password,
        ]);

        $developerTwo = $this->upsertUser([
            'email' => 'shanta.partner@findmyproperties.xyz',
            'phone' => '+8801711100007',
            'name' => 'Asif Chowdhury (Shanta & Rangs JV)',
            'signup_persona' => 'seller',
            'active_persona' => 'seller',
            'locale' => 'en',
            'password' => $password,
        ]);

        $individualOwner = $this->upsertUser([
            'email' => 'owner.dhanmondi@findmyproperties.xyz',
            'phone' => '+8801711100008',
            'name' => 'Dr. Kamrul Ahsan (Direct Owner)',
            'signup_persona' => 'seller',
            'active_persona' => 'seller',
            'locale' => 'bn',
            'password' => $password,
        ]);

        $corporateBuyer = $this->upsertUser([
            'email' => 'corporate.buyer@findmyproperties.xyz',
            'phone' => '+8801711100009',
            'name' => 'Zafar Iqbal (Apex Ventures BD)',
            'signup_persona' => 'buyer',
            'active_persona' => 'buyer',
            'locale' => 'en',
            'password' => $password,
        ]);

        // 2. User Profiles, Personas, Persona History & Verifications
        $this->seedIdentityDetails($admin, $sellerOwner, $employee, $employeeTwo, $agent, $buyer, $developerTwo, $individualOwner, $corporateBuyer);

        // 3. Organizations, Members & Subscriptions
        $roles = OrganizationRole::whereNull('organization_id')->get()->keyBy('slug');

        $concordOrg = Organization::updateOrCreate(
            ['slug' => 'concord-grand-heights-ltd'],
            [
                'owner_user_id' => $sellerOwner->id,
                'name' => 'Concord Grand Heights Ltd.',
                'type' => 'developer',
                'logo_path' => '/images/logo.jpg',
                'phone' => '+8801711100002',
                'email' => 'sales@concordgrandheights.example',
                'address' => 'Road 11, Block D, Banani, Dhaka 1213',
                'trade_license_number' => 'TRAD/DNCC/041928/2025',
                'rehab_membership_number' => 'REHAB-BD-1142',
                'description' => 'Premier Dhaka residential & mixed-use real estate developer with RAJUK-compliant luxury towers.',
                'verification_status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now()->subDays(45),
                'status' => 'active',
            ]
        );

        $shantaOrg = Organization::updateOrCreate(
            ['slug' => 'shanta-rangs-waterfront-jv'],
            [
                'owner_user_id' => $developerTwo->id,
                'name' => 'Shanta & Rangs Waterfront JV',
                'type' => 'developer',
                'logo_path' => '/images/logo.jpg',
                'phone' => '+8801711100007',
                'email' => 'concierge@shantarangswaterfront.example',
                'address' => 'Gulshan North Avenue, Gulshan 2, Dhaka 1212',
                'trade_license_number' => 'TRAD/DNCC/088192/2025',
                'rehab_membership_number' => 'REHAB-BD-0891',
                'description' => 'Flagship waterfront signature residences and Grade-A corporate floors in Gulshan & Baridhara.',
                'verification_status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now()->subDays(60),
                'status' => 'active',
            ]
        );

        $dhanmondiOwnerOrg = Organization::updateOrCreate(
            ['slug' => 'dhanmondi-heritage-owners'],
            [
                'owner_user_id' => $individualOwner->id,
                'name' => 'Dr. Kamrul Ahsan (Direct Owner)',
                'type' => 'individual',
                'phone' => '+8801711100008',
                'email' => 'owner.dhanmondi@findmyproperties.xyz',
                'address' => 'Road 9/A, Dhanmondi R/A, Dhaka 1209',
                'description' => 'Verified private property owner listing family apartments and residential plots directly.',
                'verification_status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now()->subDays(25),
                'status' => 'active',
            ]
        );

        $premierAgencyOrg = Organization::updateOrCreate(
            ['slug' => 'premier-capital-partners'],
            [
                'owner_user_id' => $agent->id,
                'name' => 'Premier Capital Partners',
                'type' => 'agency',
                'logo_path' => '/images/logo.jpg',
                'phone' => '+8801711100005',
                'email' => 'advisory@premiercapitalbd.example',
                'address' => 'Gulshan Avenue, Circle 2, Dhaka 1212',
                'trade_license_number' => 'TRAD/DNCC/055301/2025',
                'description' => 'Institutional commercial leasing and diplomatic-zone luxury advisory across Dhaka & Chattogram.',
                'verification_status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now()->subDays(30),
                'status' => 'active',
            ]
        );

        $concordOwnerMember = OrganizationMember::updateOrCreate(
            ['organization_id' => $concordOrg->id, 'user_id' => $sellerOwner->id],
            [
                'role_id' => $roles['org_owner']->id,
                'job_title' => 'Managing Director',
                'status' => 'active',
                'invited_by' => $sellerOwner->id,
                'invited_at' => now()->subDays(45),
                'joined_at' => now()->subDays(45),
                'receives_round_robin_leads' => false,
            ]
        );

        $concordEmployeeMember = OrganizationMember::updateOrCreate(
            ['organization_id' => $concordOrg->id, 'user_id' => $employee->id],
            [
                'role_id' => $roles['sales_executive']->id,
                'job_title' => 'Senior Sales Executive',
                'status' => 'active',
                'permissions_json' => ['leads.view_assigned' => true, 'calls.log' => true, 'listings.create' => true],
                'invited_by' => $sellerOwner->id,
                'invited_at' => now()->subDays(30),
                'joined_at' => now()->subDays(29),
                'receives_round_robin_leads' => true,
            ]
        );

        $concordManagerMember = OrganizationMember::updateOrCreate(
            ['organization_id' => $concordOrg->id, 'user_id' => $employeeTwo->id],
            [
                'role_id' => $roles['org_manager']->id,
                'job_title' => 'CRM & Pipeline Manager',
                'status' => 'active',
                'invited_by' => $sellerOwner->id,
                'invited_at' => now()->subDays(28),
                'joined_at' => now()->subDays(28),
                'receives_round_robin_leads' => true,
            ]
        );

        OrganizationMember::updateOrCreate(
            ['organization_id' => $shantaOrg->id, 'user_id' => $developerTwo->id],
            [
                'role_id' => $roles['org_owner']->id,
                'job_title' => 'Head of Sales',
                'status' => 'active',
                'joined_at' => now()->subDays(60),
                'receives_round_robin_leads' => true,
            ]
        );

        OrganizationMember::updateOrCreate(
            ['organization_id' => $dhanmondiOwnerOrg->id, 'user_id' => $individualOwner->id],
            [
                'role_id' => $roles['org_owner']->id,
                'job_title' => 'Direct Owner',
                'status' => 'active',
                'joined_at' => now()->subDays(25),
                'receives_round_robin_leads' => true,
            ]
        );

        OrganizationMember::updateOrCreate(
            ['organization_id' => $premierAgencyOrg->id, 'user_id' => $agent->id],
            [
                'role_id' => $roles['org_owner']->id,
                'job_title' => 'Principal Broker',
                'status' => 'active',
                'joined_at' => now()->subDays(30),
                'receives_round_robin_leads' => true,
            ]
        );

        $this->seedSubscriptions($concordOrg, $shantaOrg, $dhanmondiOwnerOrg, $sellerOwner, $developerTwo, $individualOwner, $agent);

        // 4. Seed 15 Verified Properties across Dhaka, Chattogram & Sylhet
        $properties = $this->seedProperties($admin, $sellerOwner, $developerTwo, $individualOwner, $agent, $concordOrg, $shantaOrg, $dhanmondiOwnerOrg, $premierAgencyOrg);

        // 5. Saved Properties & Buyer Requirements
        $this->seedSavedAndRequirements($buyer, $corporateBuyer, $properties);

        // 6. Seller CRM: Leads, Attributions, Activities, Call Tasks, Follow-ups, Appointments
        $leads = $this->seedCrmData($concordOrg, $shantaOrg, $dhanmondiOwnerOrg, $properties, $buyer, $corporateBuyer, $sellerOwner, $employee, $concordEmployeeMember, $concordManagerMember, $agent);

        // 7. Agent Network, Agreements, Deals & Immutable Commission Ledger
        $this->seedAgentDealsAndCommissions($admin, $agent, $buyer, $corporateBuyer, $sellerOwner, $concordOrg, $shantaOrg, $properties, $leads);

        // 8. Internal Native Advertising
        $this->seedNativeAds($admin, $sellerOwner, $developerTwo, $agent, $concordOrg, $shantaOrg, $premierAgencyOrg, $properties, $buyer);

        // 9. Platform Notifications, Analytics, Consents, Audit Logs, Security Events & Reports
        $this->seedPlatformGovernance($admin, $sellerOwner, $employee, $agent, $buyer, $concordOrg, $properties);
    }

    private function upsertUser(array $attributes, bool $isPlatformAdmin = false, ?string $platformRole = null): User
    {
        $user = User::where('email', $attributes['email'])->first();

        if (! $user) {
            $user = new User($attributes);
            $user->email_verified_at = now()->subDays(30);
            $user->phone_verified_at = now()->subDays(30);
            $user->last_login_at = now()->subHours(3);
            $user->is_platform_admin = $isPlatformAdmin;
            $user->platform_role = $platformRole;
            $user->save();

            return $user;
        }

        $user->fill([
            'name' => $attributes['name'],
            'phone' => $attributes['phone'],
            'active_persona' => $attributes['active_persona'],
            'locale' => $attributes['locale'],
            'password' => $attributes['password'],
        ]);
        $user->is_platform_admin = $isPlatformAdmin;
        $user->platform_role = $platformRole;
        $user->save();

        return $user;
    }

    private function seedIdentityDetails(User $admin, User $sellerOwner, User $employee, User $employeeTwo, User $agent, User $buyer, User $developerTwo, User $individualOwner, User $corporateBuyer): void
    {
        $profiles = [
            [$admin, 'তারিকুল ইসলাম', 'NID-****-4410', '+8801700000001', 'Platform Operations Director', 'Dhaka'],
            [$sellerOwner, 'মাহমুদুল হাসান', 'NID-****-8821', '+8801711100002', 'Real Estate Developer', 'Dhaka'],
            [$employee, 'নুসরাত জাহান', 'NID-****-5534', '+8801711100003', 'Senior Property Advisor', 'Dhaka'],
            [$employeeTwo, 'তানভীর রহমান', 'NID-****-7712', '+8801711100004', 'CRM Team Lead', 'Dhaka'],
            [$agent, 'রফিকুল আলম', 'NID-****-9940', '+8801711100005', 'Licensed Real Estate Broker', 'Dhaka'],
            [$buyer, 'ফারহানা ইয়াসমিন', 'NID-****-3318', '+8801711100006', 'Corporate Finance Manager', 'Dhaka'],
            [$developerTwo, 'আসিফ চৌধুরী', 'NID-****-6120', '+8801711100007', 'Project Director', 'Dhaka'],
            [$individualOwner, 'ডা. কামরুল আহসান', 'NID-****-2045', '+8801711100008', 'Senior Consultant Physician', 'Dhaka'],
            [$corporateBuyer, 'জাফর ইকবাল', 'NID-****-1193', '+8801711100009', 'Managing Partner', 'Dhaka'],
        ];

        foreach ($profiles as [$user, $bnName, $nid, $wa, $occ, $city]) {
            UserProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'full_name_bn' => $bnName,
                    'nid_number_masked' => $nid,
                    'whatsapp_number' => $wa,
                    'occupation' => $occ,
                    'city' => $city,
                    'preferences_json' => ['currency' => 'BDT', 'alerts_email' => true, 'alerts_whatsapp' => true],
                ]
            );
        }

        $personaMap = [
            [$admin, ['buyer' => 100]],
            [$sellerOwner, ['seller' => 100, 'buyer' => 80]],
            [$employee, ['seller' => 95]],
            [$employeeTwo, ['seller' => 95]],
            [$agent, ['agent' => 100, 'buyer' => 75]],
            [$buyer, ['buyer' => 90]],
            [$developerTwo, ['seller' => 100]],
            [$individualOwner, ['seller' => 95, 'buyer' => 60]],
            [$corporateBuyer, ['buyer' => 100]],
        ];

        foreach ($personaMap as [$user, $personas]) {
            foreach ($personas as $persona => $pct) {
                UserPersona::updateOrCreate(
                    ['user_id' => $user->id, 'persona' => $persona],
                    ['status' => 'active', 'completion_pct' => $pct, 'activated_at' => now()->subDays(25)]
                );
            }
        }

        if (! PersonaHistory::where('user_id', $sellerOwner->id)->exists()) {
            PersonaHistory::create([
                'user_id' => $sellerOwner->id,
                'from_persona' => null,
                'to_persona' => 'seller',
                'action' => 'activated',
                'ip_address' => '103.108.140.12',
                'created_at' => now()->subDays(45),
            ]);
            PersonaHistory::create([
                'user_id' => $sellerOwner->id,
                'from_persona' => 'seller',
                'to_persona' => 'buyer',
                'action' => 'activated',
                'ip_address' => '103.108.140.12',
                'created_at' => now()->subDays(12),
            ]);
            PersonaHistory::create([
                'user_id' => $agent->id,
                'from_persona' => null,
                'to_persona' => 'agent',
                'action' => 'activated',
                'ip_address' => '103.108.140.55',
                'created_at' => now()->subDays(30),
            ]);
        }

        $verifications = [
            [$sellerOwner, 'seller', 'trade_license', 'TRAD-****-1928', 'private/kyc/sellers/concord-trade-license.pdf', 'verified'],
            [$agent, 'agent', 'nid', 'NID-****-9940', 'private/kyc/agents/rafiqul-nid-front.enc', 'verified'],
            [$individualOwner, 'seller', 'nid', 'NID-****-2045', 'private/kyc/owners/kamrul-nid.enc', 'verified'],
        ];

        foreach ($verifications as [$u, $persona, $docType, $masked, $key, $status]) {
            UserVerification::updateOrCreate(
                ['user_id' => $u->id, 'document_type' => $docType],
                [
                    'persona' => $persona,
                    'document_number_masked' => $masked,
                    'storage_disk' => 'private',
                    'storage_key' => $key,
                    'status' => $status,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now()->subDays(20),
                ]
            );
        }
    }

    private function seedSubscriptions(
        Organization $concordOrg,
        Organization $shantaOrg,
        Organization $dhanmondiOwnerOrg,
        User $sellerOwner,
        User $developerTwo,
        User $individualOwner,
        User $agent
    ): void {
        $plans = SubscriptionPlan::all()->keyBy('slug');

        Subscription::updateOrCreate(
            ['organization_id' => $concordOrg->id, 'user_id' => $sellerOwner->id],
            [
                'plan_id' => $plans['seller-crm-pro']->id,
                'billing_cycle' => 'monthly',
                'status' => 'active',
                'amount_bdt' => 4990,
                'starts_at' => now()->subDays(15),
                'ends_at' => now()->addDays(15),
            ]
        );

        Subscription::updateOrCreate(
            ['organization_id' => $shantaOrg->id, 'user_id' => $developerTwo->id],
            [
                'plan_id' => $plans['developer-enterprise']->id,
                'billing_cycle' => 'yearly',
                'status' => 'active',
                'amount_bdt' => 199900,
                'starts_at' => now()->subDays(60),
                'ends_at' => now()->addDays(305),
            ]
        );

        Subscription::updateOrCreate(
            ['organization_id' => $dhanmondiOwnerOrg->id, 'user_id' => $individualOwner->id],
            [
                'plan_id' => $plans['starter-free']->id,
                'billing_cycle' => 'monthly',
                'status' => 'active',
                'amount_bdt' => 0,
                'starts_at' => now()->subDays(25),
                'ends_at' => now()->addMonths(11),
            ]
        );

        Subscription::updateOrCreate(
            ['organization_id' => null, 'user_id' => $agent->id],
            [
                'plan_id' => $plans['agent-pro']->id,
                'billing_cycle' => 'monthly',
                'status' => 'active',
                'amount_bdt' => 2990,
                'starts_at' => now()->subDays(10),
                'ends_at' => now()->addDays(20),
            ]
        );
    }

    /**
     * @return array<string, Property>
     */
    private function seedProperties(
        User $admin,
        User $sellerOwner,
        User $developerTwo,
        User $individualOwner,
        User $agent,
        Organization $concordOrg,
        Organization $shantaOrg,
        Organization $dhanmondiOwnerOrg,
        Organization $premierAgencyOrg
    ): array {
        $cats = PropertyCategory::all()->keyBy('slug');
        $areas = Area::with('upazila.district.division')->get()->keyBy('slug');
        $localities = Locality::all()->keyBy('slug');

        $images = [
            'dhanmondi_lake' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDVD9Ys4xyYg6zTp0qG0keuPoUgqtwRJYG9tqNJSOU8nDznTxRVGv4W75KZogjfqzDhGdqdTWmTJEAZjlRqI2lni4wsPXCme_1TvKbfrWTiG-4tryam2JUmOkiGbhsC0ejyDLonKXOQNh8mw7MmnDUdAcrV4Jtsf3ROokAkwlua85JuZPD66WYIMEISKCwBdyUdiNlpx5U5akAIrj8t7zdDRUErDwuSqEMIk3inYctY',
            'banani_penthouse' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDNPITDfg6QqtfRJbCne2Q-OIMSzB5ipdUlg-JKz0dFy3IMwhi5S74wCcb6ApwxMfw2uEL4TmSF9lGs8r4ImIzlKAHjTVOSH_jhbVvlqbljQevVZheMZ6AiTOpYMAIcvXMDkqmereaOb31cEC49MTw-iDveSO_n0XYT3YEyYqsduAoBYTuffH0cUEyh3qKN5SqqcbkZMk8G-cqFoKvVt0Vl_WWrpeny4nwUewr1KUZR',
            'bashundhara_studio' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuCmvlgM2sGts5hrlRpoeXaDnh1EAlo6zLnIHPKHdOvVcbCE_aPTAY2vhpiUABU_8GehSBtw9eM0qVKLnz0g7N1D5c1rgHf-uF38pzCbE3CX5VCTK1Grne-0HLrM-jU3ZgCvAcRaLRIFFNJgdrGHTLH_elAktILPeu3NlmYcGpwG4jEK2DrdePVPsxxqhkaD5SSVsTr7nkSoXcaFCLJQ5h6Tg5yW2VBLcHl613dVaoqz',
            'gulshan_corp' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuClUv0Bvdy_b2CIPlTyyO5k1-WPbJLcXM1P5yllekMOvIkuNRZ6_51oxhMh90RKuM6ps88i5Co-mr9eCUU_YlDuEYmrDDvlgAsx5m33Fa3_qYkpmAf67U5YKWac6oXGYj5KFsK_YHQnVPF2Rj7Pbkc8YSR3jAz-0i3NbtWYmkjVcCRAlZsrD3pnd0OMTZGhHoxvYE21Vmcndzbvi14MgPonGo7rkJPCM-CYGK8QgMVO',
            'uttara_duplex' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDkCV3B0HdnXcBt264dgiPKEzUbiNu19KHaNc7Uml3Jpg9P-bscDVhIQhVHAzYkDHe-KL_ygOhU_xJyGu7G9w-eRgktIXY_iS6QanK8VfaMdY1rt9Tu6CWAZIEwSDqGNsO35tvgT3kIzid7MCRI8aT71MqJ4LXQzybfGmT1MCUk8e1K7wb4kIDYj92EXPnaVFLltFgrZVoN3aShFLixb868ZHei4XANNWgSwRE8pEqG',
            'banani_dohs' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuAUrDupfbUoxxlfYel2tKLi4EkyaDg1GCr-09x54kcdh0VdyTBqXVWajBbK0Qnmj32WkcTDKxEy_EALmGPvIcQW2egGozX329HdK9fVEyh6Zb2zdrTYYMDS7NoF7Q3jSb44lSW2to3K60n7L1MZgCN0lSnTH2Wz3Gtg4TUjRYpHhemvgJFVfGgL0DANbBdY09pHU5vAPPxfBdac7FJnfUM7AlzTZA3_ORpuXmCMA-A_',
            'dhanmondi_room' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuA-KjH0fkeaB1uE9RlhV4JzKS3VdrYWE5CNDKqZrEdmPjzCt6Hmf08dYDZbMntp9ILN5G5qIqFY8OHVXyDBQaH4hbUdGoEuk3HDiquPufQr23vTXfGETULYmVkrowgPW9Igdq47OuloLwD6AreWDcP8WZBwXRoIZ7-PnNo2mM91xvb7NFCTiK_uGWxM9EYcf_7kYMIeFoanA5O6sgDFxnvE0mDg9JMFAOGZ3FBCIWij',
            'shanta_hero' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDsoJLuolfkUPeQTHR21syawbMq7B6_UMcFEsZ35-j1wK-vgBmMLNJXH68YAvh3BhHM-tvmfERPbJuaM80y2v5a9vzSMKoHH15KjUiVfUzuPcOp6la8ooWYy9n54-DjK7h4n0deas3cehhLCXOipgm_6wxDD2X1jcY5Taqoms96Kde1wbwYo0fhOg-3rU513OFP-RghKxejhAix7tZVJ4rNzjGmbTDSOPuTFD4DjOME',
            'villa_ctg' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuCWK99SSezhdYV3VmmhQmgYS40uNGZCSxfMpAa9zvOofX9W0TV_sif0O17I9hbfOrkKca67xw2-y2fGdKCW_-h8OvDF1P2BIx7074zdXmVqNlo2pffwsIt-bO-lXc0tGMIn8CpFtZWSWIyLvFcLTgEIQVXfyGEeZGw77elNXsQtuHUloMOV4kNPwKgnulJgni6NuakWeW69tlbfHlZPSJE8LV-VJ_7BQD2Dxi3IqYEA',
            'purbachal_plot' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuBtlFR1xW0Vb5HAtEIgBSg0zQz5Lk5zTdOZQEXlq_RzyBES14cqZs-Jj2OzF7zO3FuLKlHGNqgGU4nD22AKg59WO8nagrbdGMvd_hY1eM_GSNIzUwkqC3gdRppB1gtdAYTb862xtL1HNcAC2LODX-gh4IAlof5enfUddP96eiV12dyqsUzFdPPpyBC6VeKuqrWovn2XNhnUKCT2HK4x3FDv0e3DNQymzPakj0USx8px',
        ];

        $listings = [
            [
                'ref' => 'FMP-2026-0001',
                'org' => $dhanmondiOwnerOrg,
                'creator' => $individualOwner,
                'cat' => 'apartment-flat',
                'intent' => 'sell',
                'title' => 'South-Facing Lake Breeze Luxury Residence, Road 9/A, Dhanmondi',
                'title_bn' => 'সাউথ-ফেসিং লেকব্রিজ লাক্সারি রেসিডেন্স, রোড ৯/এ, ধানমন্ডি',
                'slug' => 'south-facing-lake-breeze-luxury-residence-road-9a-dhanmondi',
                'desc' => 'Ready 3-bed flat with expansive balconies, cross ventilation, 1 dedicated basement car park, RAJUK approved mutation done, and full generator backup.',
                'price' => 24500000,
                'negotiable' => true,
                'pps' => 11136.36,
                'size' => 2200,
                'unit' => 'sqft',
                'beds' => 3,
                'baths' => 3,
                'balconies' => 3,
                'floor' => 6,
                'total_floors' => 9,
                'parking' => 1,
                'furnishing' => 'semi_furnished',
                'construction' => 'ready',
                'facing' => 'south',
                'featured' => true,
                'sponsored' => false,
                'direct_owner' => true,
                'rajuk' => true,
                'area' => 'dhanmondi',
                'locality' => 'road-9a-dhanmondi',
                'address' => 'House 42, Road 9/A, Dhanmondi R/A, Dhaka 1209',
                'lat' => 23.7458000,
                'lng' => 90.3728000,
                'img' => $images['dhanmondi_lake'],
                'amenities' => ['generator_backup' => 'Full 24/7 Backup', 'lift' => '2 Passenger Lifts', 'cctv' => '24/7 Security & CCTV', 'gas' => 'Titas Piped Gas'],
            ],
            [
                'ref' => 'FMP-2026-0002',
                'org' => $concordOrg,
                'creator' => $sellerOwner,
                'cat' => 'penthouse',
                'intent' => 'sell',
                'title' => 'Sky Penthouse with Private Rooftop Garden, Block D, Banani',
                'title_bn' => 'স্কাই পেন্টহাউস উইথ প্রাইভেট রুফটপ গার্ডেন, ব্লক ডি, বনানী',
                'slug' => 'sky-penthouse-private-rooftop-garden-block-d-banani',
                'desc' => 'Signature duplex penthouse on 14th floor by Concord Grand Heights Limited, private rooftop terrace lawn, smart keyless entry, 2 dedicated car parking bays.',
                'price' => 52000000,
                'negotiable' => false,
                'pps' => 13684.21,
                'size' => 3800,
                'unit' => 'sqft',
                'beds' => 4,
                'baths' => 5,
                'balconies' => 4,
                'floor' => 14,
                'total_floors' => 14,
                'parking' => 2,
                'furnishing' => 'unfurnished',
                'construction' => 'under_construction',
                'facing' => 'south_east',
                'featured' => true,
                'sponsored' => true,
                'direct_owner' => false,
                'rajuk' => true,
                'area' => 'banani',
                'locality' => 'banani-block-d',
                'address' => 'Plot 18, Road 11, Block D, Banani, Dhaka 1213',
                'lat' => 23.7949000,
                'lng' => 90.4048000,
                'img' => $images['banani_penthouse'],
                'amenities' => ['rooftop_garden' => 'Private Sky Lawn', 'smart_lock' => 'Biometric & Keyless Entry', 'booking_discount' => '5% Special Booking Discount', 'handover' => 'December 2026'],
            ],
            [
                'ref' => 'FMP-2026-0003',
                'org' => $concordOrg,
                'creator' => $sellerOwner,
                'cat' => 'apartment-flat',
                'intent' => 'rent',
                'title' => 'Designer Studio Suite with High-Speed Fiber & Backup, Block C, Bashundhara',
                'title_bn' => 'ডিজাইনার স্টুডিও স্যুট উইথ হাই-স্পিড ফাইবার ও ব্যাকআপ, ব্লক সি, বসুন্ধরা',
                'slug' => 'designer-studio-suite-high-speed-fiber-block-c-bashundhara',
                'desc' => 'Fully furnished unit with modern AC, smart TV, modular kitchenette, inverter, 24/7 security guard & lift access. Zero brokerage, service charge included.',
                'price' => 42000,
                'negotiable' => false,
                'pps' => 49.41,
                'size' => 850,
                'unit' => 'sqft',
                'beds' => 1,
                'baths' => 1,
                'balconies' => 1,
                'floor' => 5,
                'total_floors' => 8,
                'parking' => 0,
                'furnishing' => 'furnished',
                'construction' => 'ready',
                'facing' => 'east',
                'featured' => false,
                'sponsored' => false,
                'direct_owner' => true,
                'rajuk' => true,
                'area' => 'bashundhara-ra',
                'locality' => 'bashundhara-block-c',
                'address' => 'Road 7, Block C, Bashundhara R/A, Dhaka 1229',
                'lat' => 23.8152000,
                'lng' => 90.4310000,
                'img' => $images['bashundhara_studio'],
                'amenities' => ['wifi' => '100 Mbps Dedicated Fiber', 'laundry' => 'Washer & Dryer', 'bachelor_friendly' => 'Professionals & Students Welcome'],
            ],
            [
                'ref' => 'FMP-2026-0004',
                'org' => $premierAgencyOrg,
                'creator' => $agent,
                'cat' => 'office-space',
                'intent' => 'sell',
                'title' => 'Grade-A Corporate Floor with Central HVAC, Gulshan Avenue Prime',
                'title_bn' => 'গ্রেড-এ সেন্ট্রাল এসি কর্পোরেট ফ্লোর, গুলশান এভিনিউ প্রাইম',
                'slug' => 'grade-a-corporate-floor-central-hvac-gulshan-avenue',
                'desc' => 'Represented exclusively by Premier Capital Partners. Leased to multinational tech MNC with confirmed 5-year lock-in period at ৳8.5L/month (9.2% annual yield).',
                'price' => 145000000,
                'negotiable' => false,
                'pps' => 32222.22,
                'size' => 4500,
                'unit' => 'sqft',
                'beds' => null,
                'baths' => 4,
                'balconies' => 0,
                'floor' => 11,
                'total_floors' => 18,
                'parking' => 4,
                'furnishing' => 'furnished',
                'construction' => 'ready',
                'facing' => 'west',
                'featured' => true,
                'sponsored' => false,
                'direct_owner' => false,
                'rajuk' => true,
                'area' => 'gulshan',
                'locality' => 'gulshan-2',
                'address' => 'Plot 90, Gulshan Avenue, Circle-2, Dhaka 1212',
                'lat' => 23.7945000,
                'lng' => 90.4143000,
                'img' => $images['gulshan_corp'],
                'amenities' => ['annual_roi' => '9.2% Contracted Yield', 'hvac' => 'Central VRF HVAC', 'fire_safety' => 'NFPA Certified Sprinklers'],
            ],
            [
                'ref' => 'FMP-2026-0005',
                'org' => $concordOrg,
                'creator' => $sellerOwner,
                'cat' => 'duplex',
                'intent' => 'sell',
                'title' => 'Modern Double-Height Lakeview Duplex, Sector 4, Uttara Model Town',
                'title_bn' => 'সেক্টর ৪ লেকভিউ ডুপ্লেক্স অ্যাপার্টমেন্ট, উত্তরা মডেল টাউন',
                'slug' => 'modern-double-height-lakeview-duplex-sector-4-uttara',
                'desc' => 'Spacious 4-bedroom duplex overlooking Uttara Lake park. Servant quarter, Italian marble flooring, 2 car parking bays, and private terrace patio.',
                'price' => 38000000,
                'negotiable' => true,
                'pps' => 12258.06,
                'size' => 3100,
                'unit' => 'sqft',
                'beds' => 4,
                'baths' => 4,
                'balconies' => 4,
                'floor' => 7,
                'total_floors' => 9,
                'parking' => 2,
                'furnishing' => 'semi_furnished',
                'construction' => 'ready',
                'facing' => 'south',
                'featured' => false,
                'sponsored' => true,
                'direct_owner' => false,
                'rajuk' => true,
                'area' => 'uttara',
                'locality' => 'uttara-sector-4',
                'address' => 'Road 14, Sector 4, Uttara, Dhaka 1230',
                'lat' => 23.8685000,
                'lng' => 90.3992000,
                'img' => $images['uttara_duplex'],
                'amenities' => ['servant_quarter' => 'Dedicated Maid Room + Bath', 'flooring' => 'Imported Italian Marble', 'lake_view' => 'Direct Uttara Lake Panorama'],
            ],
            [
                'ref' => 'FMP-2026-0006',
                'org' => $shantaOrg,
                'creator' => $developerTwo,
                'cat' => 'apartment-flat',
                'intent' => 'rent',
                'title' => 'Lake Road Premium Family Residence, Road 2, Banani DOHS',
                'title_bn' => 'লেকরোড প্রিমিয়াম ফ্যামিলি রেসিডেন্স, বনানী ডিওএইচএস',
                'slug' => 'lake-road-premium-family-residence-banani-dohs',
                'desc' => 'Semi-furnished 3,200 sqft diplomatic-grade residence inside high-security Banani DOHS zone with 24/7 cantonment patrol and generator backup.',
                'price' => 125000,
                'negotiable' => true,
                'pps' => 39.06,
                'size' => 3200,
                'unit' => 'sqft',
                'beds' => 4,
                'baths' => 4,
                'balconies' => 3,
                'floor' => 4,
                'total_floors' => 6,
                'parking' => 2,
                'furnishing' => 'semi_furnished',
                'construction' => 'ready',
                'facing' => 'north_east',
                'featured' => false,
                'sponsored' => false,
                'direct_owner' => true,
                'rajuk' => true,
                'area' => 'banani',
                'locality' => 'banani-dohs',
                'address' => 'Road 2, Banani DOHS, Dhaka 1206',
                'lat' => 23.7985000,
                'lng' => 90.3985000,
                'img' => $images['banani_dohs'],
                'amenities' => ['dohs_security' => '24/7 DOHS Gate Patrol', 'service_charge' => '৳15,000/month'],
            ],
            [
                'ref' => 'FMP-2026-0007',
                'org' => $dhanmondiOwnerOrg,
                'creator' => $individualOwner,
                'cat' => 'apartment-flat',
                'intent' => 'roommate',
                'title' => 'Master Bed with Attached Bath & Private Balcony, Road 27, Dhanmondi',
                'title_bn' => 'মাস্টার বেড উইথ এটাচড বাথ ও বারান্দা, রোড ২৭, ধানমন্ডি',
                'slug' => 'master-bed-attached-bath-balcony-road-27-dhanmondi',
                'desc' => 'Single seat / master suite in calm shared apartment near Dhanmondi 27. Includes high-speed WiFi, maid service, filtered drinking water, and lift.',
                'price' => 12500,
                'negotiable' => false,
                'pps' => null,
                'size' => 350,
                'unit' => 'sqft',
                'beds' => 1,
                'baths' => 1,
                'balconies' => 1,
                'floor' => 4,
                'total_floors' => 6,
                'parking' => 0,
                'furnishing' => 'furnished',
                'construction' => 'ready',
                'facing' => 'south',
                'featured' => false,
                'sponsored' => false,
                'direct_owner' => true,
                'rajuk' => true,
                'area' => 'dhanmondi',
                'locality' => 'road-27-dhanmondi',
                'address' => 'Road 27 (Old), Dhanmondi, Dhaka 1209',
                'lat' => 23.7519000,
                'lng' => 90.3755000,
                'img' => $images['dhanmondi_room'],
                'amenities' => ['utilities' => 'WiFi & Domestic Help Included', 'gender_pref' => 'Male / Young Professional'],
            ],
            [
                'ref' => 'FMP-2026-0008',
                'org' => $shantaOrg,
                'creator' => $developerTwo,
                'cat' => 'apartment-flat',
                'intent' => 'sell',
                'title' => 'Shanta Pinnacle & Rangs Waterfront Residences, Gulshan North Avenue',
                'title_bn' => 'শান্তা পিনাকল ও র‍্যাংগস ওয়াটারফ্রন্ট রেসিডেন্সেস, গুলশান নর্থ এভিনিউ',
                'slug' => 'shanta-pinnacle-rangs-waterfront-gulshan-north-avenue',
                'desc' => 'Private elevator opening directly into a 4,450 sqft double-height living foyer with serene Gulshan lakeside panorama. Exclusive ৳50 Lac launch rebate via FindMyProperties.xyz.',
                'price' => 89000000,
                'negotiable' => false,
                'pps' => 20000.00,
                'size' => 4450,
                'unit' => 'sqft',
                'beds' => 4,
                'baths' => 5,
                'balconies' => 4,
                'floor' => 16,
                'total_floors' => 22,
                'parking' => 3,
                'furnishing' => 'unfurnished',
                'construction' => 'ready',
                'facing' => 'south_west',
                'featured' => true,
                'sponsored' => true,
                'direct_owner' => false,
                'rajuk' => true,
                'area' => 'gulshan',
                'locality' => 'gulshan-north-avenue',
                'address' => 'Plot 12, Gulshan North Avenue, Gulshan 2, Dhaka 1212',
                'lat' => 23.7995000,
                'lng' => 90.4125000,
                'img' => $images['shanta_hero'],
                'amenities' => ['private_lift' => 'Biometric Direct Lift Foyer', 'clubhouse' => 'Infinity Pool & Sky Gym', 'rehab_tier' => 'Flagship JV'],
            ],
            [
                'ref' => 'FMP-2026-0009',
                'org' => $concordOrg,
                'creator' => $sellerOwner,
                'cat' => 'apartment-flat',
                'intent' => 'sell',
                'title' => '1,650 Sqft Ready 3-Bed Family Flat, Sector 11, Uttara',
                'title_bn' => '১৬৫০ স্কয়ারফুট রেডি ৩-বেড ফ্যামিলি ফ্ল্যাট, সেক্টর ১১, উত্তরা',
                'slug' => 'ready-3-bed-family-flat-sector-11-uttara',
                'desc' => 'Brand new 3-bedroom apartment near Zamzam Tower & Uttara Metro Rail station. Ideal for growing families and mortgage buyers.',
                'price' => 9800000,
                'negotiable' => true,
                'pps' => 5939.39,
                'size' => 1650,
                'unit' => 'sqft',
                'beds' => 3,
                'baths' => 3,
                'balconies' => 2,
                'floor' => 5,
                'total_floors' => 9,
                'parking' => 1,
                'furnishing' => 'unfurnished',
                'construction' => 'ready',
                'facing' => 'south',
                'featured' => false,
                'sponsored' => false,
                'direct_owner' => false,
                'rajuk' => true,
                'area' => 'uttara',
                'locality' => 'uttara-sector-11',
                'address' => 'Road 9, Sector 11, Uttara, Dhaka 1230',
                'lat' => 23.8768000,
                'lng' => 90.3885000,
                'img' => $images['dhanmondi_lake'],
                'amenities' => ['metro_proximity' => '600m to Uttara Center Metro', 'bank_loan' => 'DBH & BRAC Bank Approved'],
            ],
            [
                'ref' => 'FMP-2026-0010',
                'org' => $dhanmondiOwnerOrg,
                'creator' => $individualOwner,
                'cat' => 'residential-plot',
                'intent' => 'sell',
                'title' => 'RAJUK Approved 5 Katha Corner Residential Plot, Sector 4, Purbachal',
                'title_bn' => 'রাজউক অনুমোদিত ৫ কাঠা কর্নার আবাসিক প্লট, সেক্টর ৪, পূর্বাচল',
                'slug' => 'rajuk-approved-5-katha-corner-plot-sector-4-purbachal',
                'desc' => 'Mutation complete 5 Katha south-east corner plot facing 60-feet avenue near Sector 4 lake park and proposed commercial hub.',
                'price' => 47500000,
                'negotiable' => true,
                'pps' => null,
                'size' => 5.00,
                'unit' => 'katha',
                'beds' => null,
                'baths' => null,
                'balconies' => null,
                'floor' => null,
                'total_floors' => null,
                'parking' => null,
                'furnishing' => null,
                'construction' => 'ready',
                'facing' => 'south_east',
                'featured' => true,
                'sponsored' => false,
                'direct_owner' => true,
                'rajuk' => true,
                'area' => 'purbachal',
                'locality' => 'purbachal-sector-4',
                'address' => 'Road 203, Sector 4, Purbachal New Town, Narayanganj',
                'lat' => 23.8482000,
                'lng' => 90.5202000,
                'img' => $images['purbachal_plot'],
                'amenities' => ['road_width' => '60 ft + 30 ft Corner', 'possession' => 'Immediate Handover Ready'],
            ],
            [
                'ref' => 'FMP-2026-0011',
                'org' => $concordOrg,
                'creator' => $sellerOwner,
                'cat' => 'apartment-flat',
                'intent' => 'sell',
                'title' => 'Lakeview 2,150 Sqft Contemporary Apartment, Mirpur DOHS',
                'title_bn' => 'লেকভিউ ২১৫০ স্কয়ারফুট আধুনিক অ্যাপার্টমেন্ট, মিরপুর ডিওএইচএস',
                'slug' => 'lakeview-2150-sqft-contemporary-apartment-mirpur-dohs',
                'desc' => 'Well-ventilated 3-bed plus family living apartment in peaceful Mirpur DOHS Avenue 3 with standby generator and rooftop community hall.',
                'price' => 18500000,
                'negotiable' => true,
                'pps' => 8604.65,
                'size' => 2150,
                'unit' => 'sqft',
                'beds' => 3,
                'baths' => 4,
                'balconies' => 3,
                'floor' => 4,
                'total_floors' => 7,
                'parking' => 1,
                'furnishing' => 'semi_furnished',
                'construction' => 'ready',
                'facing' => 'south',
                'featured' => false,
                'sponsored' => false,
                'direct_owner' => false,
                'rajuk' => true,
                'area' => 'mirpur',
                'locality' => 'mirpur-dohs',
                'address' => 'Road 7, Avenue 3, Mirpur DOHS, Dhaka 1216',
                'lat' => 23.8358000,
                'lng' => 90.3692000,
                'img' => $images['banani_dohs'],
                'amenities' => ['community_hall' => 'Rooftop BBQ & Hall', 'gas' => 'Titas Gas Connection'],
            ],
            [
                'ref' => 'FMP-2026-0012',
                'org' => $premierAgencyOrg,
                'creator' => $agent,
                'cat' => 'shop-showroom',
                'intent' => 'lease',
                'title' => 'Ground & Mezzanine Flagship Showroom, Motijheel Commercial Area',
                'title_bn' => 'গ্রাউন্ড ও মেজানাইন ফ্ল্যাগশিপ শোরুম, মতিঝিল বাণিজ্যিক এলাকা',
                'slug' => 'ground-mezzanine-flagship-showroom-motijheel-ca',
                'desc' => 'High-visibility 3,400 sqft banking/brand showroom on Motijheel main road with wide glass frontage, central AC provision, and 24/7 vault-ready security.',
                'price' => 340000,
                'negotiable' => true,
                'pps' => 100.00,
                'size' => 3400,
                'unit' => 'sqft',
                'beds' => null,
                'baths' => 2,
                'balconies' => 0,
                'floor' => 1,
                'total_floors' => 14,
                'parking' => 3,
                'furnishing' => 'unfurnished',
                'construction' => 'ready',
                'facing' => 'east',
                'featured' => false,
                'sponsored' => false,
                'direct_owner' => false,
                'rajuk' => true,
                'area' => 'motijheel',
                'locality' => 'motijheel-ca',
                'address' => '45 Motijheel C/A, Dhaka 1000',
                'lat' => 23.7330000,
                'lng' => 90.4172000,
                'img' => $images['gulshan_corp'],
                'amenities' => ['frontage' => '45 ft Glass Frontage', 'power_load' => '150 KVA Dedicated Substation'],
            ],
            [
                'ref' => 'FMP-2026-0013',
                'org' => $shantaOrg,
                'creator' => $developerTwo,
                'cat' => 'villa',
                'intent' => 'sell',
                'title' => 'Hillside Signature Villa with Private Courtyard, South Khulshi, Chattogram',
                'title_bn' => 'হিলসাইড সিগনেচার ভিলা উইথ প্রাইভেট কোর্টইয়ার্ড, দক্ষিণ খুলশী, চট্টগ্রাম',
                'slug' => 'hillside-signature-villa-south-khulshi-chattogram',
                'desc' => 'Architectural 5-bedroom tropical villa nestled on South Khulshi green ridge with landscaped garden, double car garage, and solar hybrid power.',
                'price' => 64000000,
                'negotiable' => true,
                'pps' => 13333.33,
                'size' => 4800,
                'unit' => 'sqft',
                'beds' => 5,
                'baths' => 6,
                'balconies' => 4,
                'floor' => 1,
                'total_floors' => 3,
                'parking' => 2,
                'furnishing' => 'semi_furnished',
                'construction' => 'ready',
                'facing' => 'south',
                'featured' => true,
                'sponsored' => false,
                'direct_owner' => false,
                'rajuk' => false,
                'area' => 'khulshi',
                'locality' => 'south-khulshi',
                'address' => 'Road 4, South Khulshi, Chattogram 4225',
                'lat' => 22.3595000,
                'lng' => 91.8122000,
                'img' => $images['villa_ctg'],
                'amenities' => ['cda_approved' => 'CDA Approved Plan', 'garden' => 'Private Landscaped Lawn', 'solar' => '10 kW Solar Hybrid'],
            ],
            [
                'ref' => 'FMP-2026-0014',
                'org' => $premierAgencyOrg,
                'creator' => $agent,
                'cat' => 'warehouse',
                'intent' => 'rent',
                'title' => '12,000 Sqft Port-Access Logistics Warehouse, Agrabad Access Road, Chattogram',
                'title_bn' => '১২,০০০ স্কয়ারফুট পোর্ট-এক্সেস লজিস্টিকস ওয়্যারহাউস, আগ্রাবাদ, চট্টগ্রাম',
                'slug' => 'port-access-logistics-warehouse-agrabad-chattogram',
                'desc' => 'High-ceiling steel-structure warehouse with 28ft clear height, container loading bays, 3-phase industrial power, just 12 minutes from Chattogram Port Gate.',
                'price' => 260000,
                'negotiable' => true,
                'pps' => 21.67,
                'size' => 12000,
                'unit' => 'sqft',
                'beds' => null,
                'baths' => 3,
                'balconies' => 0,
                'floor' => 1,
                'total_floors' => 1,
                'parking' => 6,
                'furnishing' => 'unfurnished',
                'construction' => 'ready',
                'facing' => 'north',
                'featured' => false,
                'sponsored' => false,
                'direct_owner' => false,
                'rajuk' => false,
                'area' => 'agrabad',
                'locality' => 'agrabad-access-road',
                'address' => 'Agrabad Access Road, Double Mooring, Chattogram 4100',
                'lat' => 22.3270000,
                'lng' => 91.8110000,
                'img' => $images['gulshan_corp'],
                'amenities' => ['clear_height' => '28 ft Center Height', 'loading_dock' => '40-ft Container Access'],
            ],
            [
                'ref' => 'FMP-2026-0015',
                'org' => $concordOrg,
                'creator' => $sellerOwner,
                'cat' => 'independent-house',
                'intent' => 'sell',
                'title' => 'Block B 4-Katha Modern Residence, Shahjalal Upashahar, Sylhet',
                'title_bn' => 'ব্লক বি ৪-কাঠা আধুনিক বাড়ি, শাহজালাল উপশহর, সিলেট',
                'slug' => 'block-b-4-katha-modern-residence-shahjalal-upashahar-sylhet',
                'desc' => 'Newly built 3-story residential home in prime Shahjalal Upashahar Block B, ideal for NRB families seeking secure gated living in Sylhet.',
                'price' => 32000000,
                'negotiable' => true,
                'pps' => 8888.89,
                'size' => 3600,
                'unit' => 'sqft',
                'beds' => 5,
                'baths' => 5,
                'balconies' => 4,
                'floor' => 1,
                'total_floors' => 3,
                'parking' => 2,
                'furnishing' => 'semi_furnished',
                'construction' => 'ready',
                'facing' => 'south',
                'featured' => false,
                'sponsored' => false,
                'direct_owner' => false,
                'rajuk' => false,
                'area' => 'shahjalal-upashahar',
                'locality' => 'upashahar-block-b',
                'address' => 'Road 6, Block B, Shahjalal Upashahar, Sylhet 3100',
                'lat' => 24.8879000,
                'lng' => 91.8850000,
                'img' => $images['uttara_duplex'],
                'amenities' => ['nrb_ready' => 'Single-Title Clear Registry', 'cctv' => 'Smart Perimeter Security'],
            ],
        ];

        $created = [];
        foreach ($listings as $idx => $item) {
            $area = $areas[$item['area']];
            $locality = $localities[$item['locality']] ?? null;
            $upazila = $area->upazila;
            $district = $upazila?->district;
            $division = $district?->division;

            $property = Property::updateOrCreate(
                ['reference_code' => $item['ref']],
                [
                    'organization_id' => $item['org']->id,
                    'created_by_user_id' => $item['creator']->id,
                    'category_id' => $cats[$item['cat']]->id,
                    'intent' => $item['intent'],
                    'title' => $item['title'],
                    'title_bn' => $item['title_bn'],
                    'slug' => $item['slug'],
                    'description' => $item['desc'],
                    'asking_price' => $item['price'],
                    'currency' => 'BDT',
                    'negotiable' => $item['negotiable'],
                    'price_per_sqft' => $item['pps'],
                    'service_charge' => $item['intent'] === 'rent' ? 5000 : null,
                    'size_value' => $item['size'],
                    'size_unit' => $item['unit'],
                    'bedrooms' => $item['beds'],
                    'bathrooms' => $item['baths'],
                    'balconies' => $item['balconies'],
                    'floor_number' => $item['floor'],
                    'total_floors' => $item['total_floors'],
                    'parking_spaces' => $item['parking'],
                    'furnishing_status' => $item['furnishing'],
                    'construction_status' => $item['construction'],
                    'facing' => $item['facing'],
                    'status' => 'published',
                    'verification_status' => 'verified',
                    'is_featured' => $item['featured'],
                    'is_sponsored' => $item['sponsored'],
                    'is_direct_owner' => $item['direct_owner'],
                    'is_rajuk_approved' => $item['rajuk'],
                    'area_id' => $area->id,
                    'locality_id' => $locality?->id,
                    'address' => $item['address'],
                    'latitude' => $item['lat'],
                    'longitude' => $item['lng'],
                    'views_count' => 140 + ($idx * 37),
                    'enquiries_count' => 4 + ($idx % 7),
                    'saves_count' => 12 + ($idx * 3),
                    'published_at' => now()->subDays(20 - $idx),
                    'expires_at' => now()->addDays(90),
                ]
            );

            PropertyLocation::updateOrCreate(
                ['property_id' => $property->id],
                [
                    'division_id' => $division?->id,
                    'district_id' => $district?->id,
                    'upazila_id' => $upazila?->id,
                    'area_id' => $area->id,
                    'locality_id' => $locality?->id,
                    'postal_code' => $area->postal_code,
                    'formatted_address' => $item['address'],
                    'latitude' => $item['lat'],
                    'longitude' => $item['lng'],
                ]
            );

            foreach ($item['amenities'] as $attrKey => $attrVal) {
                PropertyAttribute::updateOrCreate(
                    ['property_id' => $property->id, 'attribute_key' => $attrKey],
                    ['attribute_value' => $attrVal]
                );
            }

            PropertyMedia::updateOrCreate(
                ['property_id' => $property->id, 'sort_order' => 1],
                [
                    'media_type' => 'photo',
                    'disk' => 'public',
                    'path' => $item['img'],
                    'thumbnail_path' => $item['img'],
                    'caption' => $item['title'],
                    'is_primary' => true,
                ]
            );

            PropertyMedia::updateOrCreate(
                ['property_id' => $property->id, 'sort_order' => 2],
                [
                    'media_type' => 'floor_plan',
                    'disk' => 'public',
                    'path' => $images['banani_penthouse'],
                    'caption' => 'Architectural Floor Plan Layout',
                    'is_primary' => false,
                ]
            );

            PropertyDocument::updateOrCreate(
                ['property_id' => $property->id, 'document_type' => 'title_deed'],
                [
                    'uploaded_by' => $item['creator']->id,
                    'storage_disk' => 'private',
                    'storage_key' => "private/deeds/{$item['ref']}/title-deed-verified.pdf",
                    'original_filename' => "{$item['ref']}-title-deed.pdf",
                    'mime_type' => 'application/pdf',
                    'file_size_bytes' => 1458200,
                    'verification_status' => 'verified',
                    'verified_by' => $admin->id,
                    'verified_at' => now()->subDays(18 - min($idx, 15)),
                    'reviewer_notes' => 'Ownership chain and mutation khatian verified.',
                ]
            );

            if (! $property->statusHistory()->exists()) {
                ListingStatusHistory::create([
                    'property_id' => $property->id,
                    'actor_user_id' => $item['creator']->id,
                    'from_status' => null,
                    'to_status' => 'pending_review',
                    'reason' => 'Initial submission for verification.',
                    'created_at' => now()->subDays(21 - $idx),
                ]);
                ListingStatusHistory::create([
                    'property_id' => $property->id,
                    'actor_user_id' => $admin->id,
                    'from_status' => 'pending_review',
                    'to_status' => 'published',
                    'reason' => 'Documents verified and listing published.',
                    'created_at' => now()->subDays(20 - $idx),
                ]);
            }

            $created[$item['ref']] = $property;
        }

        return $created;
    }

    private function seedSavedAndRequirements(User $buyer, User $corporateBuyer, array $properties): void
    {
        foreach (['FMP-2026-0001', 'FMP-2026-0005', 'FMP-2026-0009'] as $ref) {
            SavedProperty::updateOrCreate(
                ['user_id' => $buyer->id, 'property_id' => $properties[$ref]->id],
                ['notes' => 'Shortlisted for weekend family visit.']
            );
        }

        $cats = PropertyCategory::all()->keyBy('slug');
        $areas = Area::all()->keyBy('slug');
        $dhaka = District::where('slug', 'dhaka-district')->first();
        $ctg = District::where('slug', 'chattogram-district')->first();

        $requirements = [
            [
                'code' => 'BD-BUY-89241',
                'user' => $corporateBuyer,
                'cat' => 'apartment-flat',
                'area' => 'baridhara',
                'district' => $dhaka,
                'intent' => 'buy',
                'title' => '২৫০০+ স্কয়ারফুট রেডি ফ্ল্যাট প্রয়োজন — বারিধারা ডিপ্লোম্যাটিক জোন / গুলশান ২',
                'desc' => 'ভেরিফাইড কর্পোরেট ক্লায়েন্টের জন্য অবিলম্বে কেনার উদ্দেশ্যে ৪ বেডের সাউথ ফেসিং রেডি ফ্ল্যাট আবশ্যক। রাজউক অনুমোদন ও একক মালিকানা ক্লিয়ার থাকতে হবে।',
                'min' => 45000000,
                'max' => 65000000,
                'min_sqft' => 2500,
                'max_sqft' => 4500,
                'beds' => 4,
                'baths' => 4,
                'facing' => 'south',
                'payment' => 'cash',
                'urgency' => 'urgent',
                'privacy' => 'anonymized_public',
            ],
            [
                'code' => 'BD-BUY-89242',
                'user' => $buyer,
                'cat' => 'apartment-flat',
                'area' => 'uttara',
                'district' => $dhaka,
                'intent' => 'buy',
                'title' => 'Ready 3-Bed Family Apartment in Uttara Sector 4, 7, or 11',
                'desc' => 'Looking for a bright 1550–1850 sqft ready apartment near Uttara Lake or Metro Rail with car parking and bank loan eligibility.',
                'min' => 8000000,
                'max' => 11500000,
                'min_sqft' => 1550,
                'max_sqft' => 1900,
                'beds' => 3,
                'baths' => 3,
                'facing' => 'south',
                'payment' => 'cash_or_loan',
                'urgency' => 'within_1_month',
                'privacy' => 'agents_only',
            ],
            [
                'code' => 'BD-RENT-89243',
                'user' => $corporateBuyer,
                'cat' => 'office-space',
                'area' => 'gulshan',
                'district' => $dhaka,
                'intent' => 'rent',
                'title' => 'Grade-A Tech Office Space (3,500–5,000 Sqft) in Gulshan 2 / Banani',
                'desc' => 'Expanding fintech engineering hub seeking plug-and-play or warm-shell floor with full backup and 4+ parking slots.',
                'min' => 350000,
                'max' => 650000,
                'min_sqft' => 3500,
                'max_sqft' => 5000,
                'beds' => null,
                'baths' => 3,
                'facing' => null,
                'payment' => 'cash',
                'urgency' => 'within_1_month',
                'privacy' => 'verified_sellers',
            ],
            [
                'code' => 'BD-BUY-89244',
                'user' => $buyer,
                'cat' => 'villa',
                'area' => 'khulshi',
                'district' => $ctg,
                'intent' => 'buy',
                'title' => 'Independent Residence or Duplex in South Khulshi / Nasirabad, Chattogram',
                'desc' => 'Seeking 3,200+ sqft quiet family residence with CDA plan approval.',
                'min' => 35000000,
                'max' => 70000000,
                'min_sqft' => 3200,
                'max_sqft' => 5500,
                'beds' => 4,
                'baths' => 4,
                'facing' => 'south',
                'payment' => 'cash_or_loan',
                'urgency' => 'within_3_months',
                'privacy' => 'anonymized_public',
            ],
        ];

        foreach ($requirements as $req) {
            BuyerRequirement::updateOrCreate(
                ['reference_code' => $req['code']],
                [
                    'user_id' => $req['user']->id,
                    'category_id' => $cats[$req['cat']]->id,
                    'area_id' => $areas[$req['area']]->id,
                    'district_id' => $req['district']?->id,
                    'intent' => $req['intent'],
                    'title' => $req['title'],
                    'description' => $req['desc'],
                    'budget_min' => $req['min'],
                    'budget_max' => $req['max'],
                    'min_size_sqft' => $req['min_sqft'],
                    'max_size_sqft' => $req['max_sqft'],
                    'min_bedrooms' => $req['beds'],
                    'min_bathrooms' => $req['baths'],
                    'preferred_facing' => $req['facing'],
                    'payment_method' => $req['payment'],
                    'urgency' => $req['urgency'],
                    'privacy_level' => $req['privacy'],
                    'status' => 'active',
                    'needed_by' => now()->addDays(45),
                    'expires_at' => now()->addDays(90),
                ]
            );
        }
    }

    /**
     * @return array<int, Lead>
     */
    private function seedCrmData(
        Organization $concordOrg,
        Organization $shantaOrg,
        Organization $dhanmondiOwnerOrg,
        array $properties,
        User $buyer,
        User $corporateBuyer,
        User $sellerOwner,
        User $employee,
        OrganizationMember $empMember,
        OrganizationMember $mgrMember,
        User $agent
    ): array {
        $stages = CrmPipelineStage::whereNull('organization_id')->get()->keyBy('slug');

        $leadsSeed = [
            [
                'org' => $concordOrg,
                'prop' => $properties['FMP-2026-0002'],
                'buyer' => $corporateBuyer,
                'emp' => $empMember,
                'agent' => null,
                'name' => 'Zafar Iqbal',
                'phone' => '+8801711100009',
                'email' => 'corporate.buyer@findmyproperties.xyz',
                'msg' => 'Interested in the Banani Block D Sky Penthouse with 5% booking discount. Please call after 3 PM.',
                'pref' => 'phone',
                'source' => 'ad_campaign',
                'stage' => 'property_visit_scheduled',
                'priority' => 'urgent',
                'budget' => 52000000,
                'next_fu' => now()->addHours(3),
                'last_contact' => now()->subDay(),
                'utm_source' => 'findmyproperties_native',
                'utm_medium' => 'sponsored_card',
                'utm_campaign' => 'banani_sky_penthouse_q4',
                'status' => 'open',
            ],
            [
                'org' => $concordOrg,
                'prop' => $properties['FMP-2026-0005'],
                'buyer' => $buyer,
                'emp' => $empMember,
                'agent' => $agent,
                'name' => 'Farhana Yasmin',
                'phone' => '+8801711100006',
                'email' => 'buyer@findmyproperties.xyz',
                'msg' => 'Looking to schedule a Saturday morning visit for the Uttara Sector 4 duplex.',
                'pref' => 'whatsapp',
                'source' => 'agent_referral',
                'stage' => 'negotiation',
                'priority' => 'high',
                'budget' => 36500000,
                'next_fu' => now()->subHours(4), // Overdue follow-up for CRM testing!
                'last_contact' => now()->subDays(2),
                'utm_source' => 'direct',
                'utm_medium' => 'organic',
                'utm_campaign' => null,
                'status' => 'open',
            ],
            [
                'org' => $concordOrg,
                'prop' => $properties['FMP-2026-0009'],
                'buyer' => $buyer,
                'emp' => $empMember,
                'agent' => $agent,
                'name' => 'Imran Hossain',
                'phone' => '+8801819223344',
                'email' => 'imran.hossain@example.com',
                'msg' => 'Checking DBH home loan eligibility on Sector 11 1,650 sqft flat.',
                'pref' => 'phone',
                'source' => 'property_enquiry',
                'stage' => 'converted',
                'priority' => 'high',
                'budget' => 9800000,
                'next_fu' => null,
                'last_contact' => now()->subDays(3),
                'utm_source' => 'google',
                'utm_medium' => 'cpc',
                'utm_campaign' => 'uttara_ready_flats',
                'status' => 'converted',
            ],
            [
                'org' => $concordOrg,
                'prop' => $properties['FMP-2026-0003'],
                'buyer' => null,
                'emp' => $mgrMember,
                'agent' => null,
                'name' => 'Mehedi Hasan Rony',
                'phone' => '+8801911445566',
                'email' => 'rony.nsu@example.com',
                'msg' => 'Want to rent the Bashundhara Block C furnished studio from next month.',
                'pref' => 'whatsapp',
                'source' => 'callback_request',
                'stage' => 'new',
                'priority' => 'medium',
                'budget' => 42000,
                'next_fu' => now()->addHours(2),
                'last_contact' => null,
                'utm_source' => 'facebook',
                'utm_medium' => 'social',
                'utm_campaign' => 'bashundhara_rentals',
                'status' => 'open',
            ],
            [
                'org' => $concordOrg,
                'prop' => $properties['FMP-2026-0011'],
                'buyer' => null,
                'emp' => $empMember,
                'agent' => null,
                'name' => 'Col. (Retd.) Tariq Aziz',
                'phone' => '+8801715889900',
                'email' => 'tariq.aziz@example.com',
                'msg' => 'Interested in Mirpur DOHS 2,150 sqft flat; please share floor plan PDF.',
                'pref' => 'email',
                'source' => 'property_enquiry',
                'stage' => 'contact_pending',
                'priority' => 'medium',
                'budget' => 18000000,
                'next_fu' => now()->addDay(),
                'last_contact' => null,
                'utm_source' => 'direct',
                'utm_medium' => 'search',
                'utm_campaign' => null,
                'status' => 'open',
            ],
            [
                'org' => $dhanmondiOwnerOrg,
                'prop' => $properties['FMP-2026-0001'],
                'buyer' => $buyer,
                'emp' => null,
                'agent' => $agent,
                'name' => 'Sabina Yasmin Chowdhury',
                'phone' => '+8801712776655',
                'email' => 'sabina.c@example.com',
                'msg' => 'Direct cash offer for Road 9/A Dhanmondi 2,200 sqft residence.',
                'pref' => 'phone',
                'source' => 'agent_referral',
                'stage' => 'converted',
                'priority' => 'urgent',
                'budget' => 24500000,
                'next_fu' => null,
                'last_contact' => now()->subDays(5),
                'utm_source' => 'agent_network',
                'utm_medium' => 'referral',
                'utm_campaign' => null,
                'status' => 'converted',
            ],
            [
                'org' => $shantaOrg,
                'prop' => $properties['FMP-2026-0008'],
                'buyer' => $corporateBuyer,
                'emp' => null,
                'agent' => null,
                'name' => 'Zafar Iqbal',
                'phone' => '+8801711100009',
                'email' => 'corporate.buyer@findmyproperties.xyz',
                'msg' => 'Requesting private architectural tour of Shanta Pinnacle 4,450 sqft sky residence.',
                'pref' => 'phone',
                'source' => 'ad_campaign',
                'stage' => 'meeting_scheduled',
                'priority' => 'urgent',
                'budget' => 89000000,
                'next_fu' => now()->addDay(),
                'last_contact' => now()->subHours(18),
                'utm_source' => 'findmyproperties_native',
                'utm_medium' => 'hero_spotlight',
                'utm_campaign' => 'shanta_pinnacle_launch',
                'status' => 'open',
            ],
        ];

        $leads = [];
        foreach ($leadsSeed as $idx => $item) {
            $lead = Lead::updateOrCreate(
                [
                    'organization_id' => $item['org']->id,
                    'customer_phone' => $item['phone'],
                    'property_id' => $item['prop']->id,
                ],
                [
                    'buyer_user_id' => $item['buyer']?->id,
                    'assigned_employee_id' => $item['emp']?->id,
                    'assigned_agent_id' => $item['agent']?->id,
                    'customer_name' => $item['name'],
                    'customer_email' => $item['email'],
                    'message' => $item['msg'],
                    'preferred_contact' => $item['pref'],
                    'source' => $item['source'],
                    'stage_id' => $stages[$item['stage']]->id,
                    'priority' => $item['priority'],
                    'estimated_budget' => $item['budget'],
                    'next_follow_up_at' => $item['next_fu'],
                    'last_contacted_at' => $item['last_contact'],
                    'utm_source' => $item['utm_source'],
                    'utm_medium' => $item['utm_medium'],
                    'utm_campaign' => $item['utm_campaign'],
                    'consent_given' => true,
                    'consent_given_at' => now()->subDays(5 - min($idx, 4)),
                    'status' => $item['status'],
                ]
            );

            LeadAttribution::updateOrCreate(
                ['lead_id' => $lead->id],
                [
                    'utm_source' => $item['utm_source'],
                    'utm_medium' => $item['utm_medium'],
                    'utm_campaign' => $item['utm_campaign'],
                    'landing_page' => "/properties/{$item['prop']->slug}",
                    'referrer_url' => 'https://findmyproperties.xyz/listings',
                    'first_touch' => ['source' => $item['utm_source'], 'timestamp' => now()->subDays(6)->toIso8601String()],
                    'last_touch' => ['source' => $item['utm_source'], 'campaign' => $item['utm_campaign']],
                ]
            );

            if (! $lead->activities()->exists()) {
                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'organization_id' => $item['org']->id,
                    'actor_user_id' => $item['buyer']?->id ?? $sellerOwner->id,
                    'type' => 'created',
                    'payload' => ['source' => $item['source'], 'property_ref' => $item['prop']->reference_code],
                    'created_at' => now()->subDays(5 - min($idx, 4)),
                ]);
            }

            $leads[] = $lead;
        }

        // Seed Call Tasks covering EVERY Call Console bucket: Today, Pending, Tomorrow, Overdue, Completed, Missed
        $callSeeds = [
            // Overdue
            ['lead' => $leads[1], 'emp' => $empMember, 'at' => now()->subHours(4), 'status' => 'scheduled', 'outcome' => null, 'dur' => null, 'notes' => 'Follow up on Uttara Sector 4 duplex revised offer.', 'next' => 'Confirm Saturday site visit'],
            // Today
            ['lead' => $leads[0], 'emp' => $empMember, 'at' => now()->addHours(2), 'status' => 'scheduled', 'outcome' => null, 'dur' => null, 'notes' => 'Confirm VIP rooftop visit timing for Banani penthouse.', 'next' => 'Send floor plan PDF'],
            // Pending
            ['lead' => $leads[3], 'emp' => $mgrMember, 'at' => now()->addHours(1), 'status' => 'pending', 'outcome' => null, 'dur' => null, 'notes' => 'New Bashundhara Studio rental callback request.', 'next' => 'Verify move-in date'],
            // Tomorrow
            ['lead' => $leads[4], 'emp' => $empMember, 'at' => now()->addDay()->setTime(11, 0), 'status' => 'scheduled', 'outcome' => null, 'dur' => null, 'notes' => 'Walk Col. Tariq through Mirpur DOHS parking allocation.', 'next' => 'Schedule tour'],
            // Completed
            ['lead' => $leads[2], 'emp' => $empMember, 'at' => now()->subDays(2), 'status' => 'completed', 'outcome' => 'visit_booked', 'dur' => 412, 'notes' => 'Client agreed to ৳98L price with DBH loan pre-approval.', 'next' => 'Prepare booking agreement'],
            // Missed
            ['lead' => $leads[1], 'emp' => $empMember, 'at' => now()->subDay()->setTime(15, 30), 'status' => 'missed', 'outcome' => 'no_answer', 'dur' => 0, 'notes' => 'Client was in board meeting; requested WhatsApp ping.', 'next' => 'Retry today'],
        ];

        foreach ($callSeeds as $c) {
            CallTask::updateOrCreate(
                [
                    'organization_id' => $c['lead']->organization_id,
                    'lead_id' => $c['lead']->id,
                    'status' => $c['status'],
                ],
                [
                    'assigned_employee_id' => $c['emp']->id,
                    'scheduled_at' => $c['at'],
                    'outcome' => $c['outcome'],
                    'duration_seconds' => $c['dur'],
                    'notes' => $c['notes'],
                    'next_action' => $c['next'],
                    'completed_at' => $c['status'] === 'completed' ? $c['at']->copy()->addMinutes(7) : null,
                ]
            );
        }

        // Follow-up Tasks
        FollowUpTask::updateOrCreate(
            ['organization_id' => $concordOrg->id, 'lead_id' => $leads[0]->id, 'title' => 'Send 5% Early Bird Booking Brochure'],
            [
                'assigned_employee_id' => $empMember->id,
                'channel' => 'whatsapp',
                'due_at' => now()->addHours(4),
                'priority' => 'urgent',
                'status' => 'pending',
                'notes' => 'Share payment milestone schedule for December 2026 handover.',
            ]
        );

        FollowUpTask::updateOrCreate(
            ['organization_id' => $concordOrg->id, 'lead_id' => $leads[1]->id, 'title' => 'Submit Bank Valuation Papers'],
            [
                'assigned_employee_id' => $empMember->id,
                'channel' => 'email',
                'due_at' => now()->subHours(6),
                'priority' => 'high',
                'status' => 'overdue',
                'notes' => 'Client requested RAJUK plan copy for home loan assessment.',
            ]
        );

        // Appointments
        Appointment::updateOrCreate(
            ['organization_id' => $concordOrg->id, 'lead_id' => $leads[0]->id, 'type' => 'property_visit'],
            [
                'property_id' => $properties['FMP-2026-0002']->id,
                'assigned_employee_id' => $empMember->id,
                'scheduled_at' => now()->addDays(2)->setTime(15, 0),
                'location' => 'Plot 18, Road 11, Block D, Banani, Dhaka',
                'status' => 'confirmed',
                'notes' => 'Project engineer will join for rooftop garden walkthrough.',
            ]
        );

        return $leads;
    }

    private function seedAgentDealsAndCommissions(
        User $admin,
        User $agent,
        User $buyer,
        User $corporateBuyer,
        User $sellerOwner,
        Organization $concordOrg,
        Organization $shantaOrg,
        array $properties,
        array $leads
    ): void {
        $dhaka = District::where('slug', 'dhaka-district')->first();
        $uttara = Area::where('slug', 'uttara')->first();
        $gulshan = Area::where('slug', 'gulshan')->first();
        $banani = Area::where('slug', 'banani')->first();

        AgentProfile::updateOrCreate(
            ['user_id' => $agent->id],
            [
                'primary_district_id' => $dhaka?->id,
                'agency_name' => 'Premier Capital Partners',
                'license_number' => 'FMP-BRK-2026-019',
                'years_experience' => 9,
                'service_area_ids' => array_values(array_filter([$gulshan?->id, $banani?->id, $uttara?->id])),
                'specializations' => ['luxury', 'commercial', 'residential'],
                'bio' => 'Verified luxury residential & Grade-A commercial property advisor serving Gulshan, Banani, Baridhara, and Uttara.',
                'verification_status' => 'verified',
                'rating_avg' => 4.92,
                'deals_closed_count' => 14,
                'is_featured' => true,
            ]
        );

        // Agent Private & Shared Customers
        AgentCustomer::updateOrCreate(
            ['agent_user_id' => $agent->id, 'phone' => '+8801711100006'],
            [
                'buyer_user_id' => $buyer->id,
                'customer_type' => 'buyer',
                'name' => 'Farhana Yasmin',
                'email' => 'buyer@findmyproperties.xyz',
                'budget_min' => 8000000,
                'budget_max' => 38000000,
                'preferred_area_id' => $uttara?->id,
                'requirements_notes' => 'Prefers south-facing lakeview apartments in Uttara or Dhanmondi.',
                'is_shared_with_seller' => true,
                'status' => 'matched',
            ]
        );

        AgentCustomer::updateOrCreate(
            ['agent_user_id' => $agent->id, 'phone' => '+8801713004455'],
            [
                'customer_type' => 'investor',
                'name' => 'Engr. Shafiqur Rahman (Private NRB Client)',
                'email' => 'shafiqur.nrb@example.com',
                'budget_min' => 50000000,
                'budget_max' => 150000000,
                'preferred_area_id' => $gulshan?->id,
                'requirements_notes' => 'Strictly confidential yield-generating commercial floor buyer in Gulshan/Banani.',
                'is_shared_with_seller' => false,
                'status' => 'active',
            ]
        );

        // Seller-Agent Relationships
        $concordRel = SellerAgentRelationship::updateOrCreate(
            ['organization_id' => $concordOrg->id, 'agent_user_id' => $agent->id],
            [
                'status' => 'active',
                'can_publish_listings' => false,
                'can_receive_leads' => true,
                'approved_by' => $sellerOwner->id,
                'approved_at' => now()->subDays(40),
                'notes' => 'Authorized referral broker for Uttara & Banani inventory.',
            ]
        );

        $shantaRel = SellerAgentRelationship::updateOrCreate(
            ['organization_id' => $shantaOrg->id, 'agent_user_id' => $agent->id],
            [
                'status' => 'active',
                'can_publish_listings' => false,
                'can_receive_leads' => true,
                'approved_by' => $admin->id,
                'approved_at' => now()->subDays(30),
                'notes' => 'Authorized institutional broker for Gulshan Waterfront & Commercial assets.',
            ]
        );

        // Commission Agreements (matching Journey 3: 1% Uttara agreement!)
        $uttaraAgreement = CommissionAgreement::updateOrCreate(
            ['agreement_code' => 'AGR-2026-001'],
            [
                'relationship_id' => $concordRel->id,
                'organization_id' => $concordOrg->id,
                'agent_user_id' => $agent->id,
                'property_id' => null,
                'agreement_type' => 'percentage',
                'rate_or_amount' => 1.00,
                'currency' => 'BDT',
                'starts_at' => now()->subDays(40),
                'ends_at' => now()->addMonths(10),
                'status' => 'active',
                'terms_summary' => '1.00% seller-paid brokerage commission on verified closing value upon deed registration.',
                'signed_by_seller_id' => $sellerOwner->id,
                'signed_at' => now()->subDays(40),
            ]
        );

        $fixedAgreement = CommissionAgreement::updateOrCreate(
            ['agreement_code' => 'AGR-2026-002'],
            [
                'relationship_id' => $shantaRel->id,
                'organization_id' => $shantaOrg->id,
                'agent_user_id' => $agent->id,
                'property_id' => $properties['FMP-2026-0008']->id,
                'agreement_type' => 'fixed',
                'rate_or_amount' => 450000.00,
                'currency' => 'BDT',
                'starts_at' => now()->subDays(25),
                'ends_at' => now()->addMonths(6),
                'status' => 'active',
                'terms_summary' => 'Fixed ৳4,50,000 success fee on Shanta Pinnacle unit sale.',
                'signed_by_seller_id' => $shantaOrg->owner_user_id,
                'signed_at' => now()->subDays(25),
            ]
        );

        // Deals
        $closedDeal = Deal::updateOrCreate(
            ['deal_code' => 'DEAL-2026-001'],
            [
                'property_id' => $properties['FMP-2026-0009']->id,
                'organization_id' => $concordOrg->id,
                'buyer_user_id' => $buyer->id,
                'agent_user_id' => $agent->id,
                'lead_id' => $leads[2]->id,
                'agreement_id' => $uttaraAgreement->id,
                'transaction_amount' => 10000000, // ৳1 Crore -> 1% = ৳100,000
                'currency' => 'BDT',
                'deal_type' => 'sale',
                'status' => 'completed',
                'closing_notes' => 'Registered at Uttara Sub-Registry office with full payment cleared.',
                'closed_at' => now()->subDays(3),
            ]
        );

        $negotiationDeal = Deal::updateOrCreate(
            ['deal_code' => 'DEAL-2026-002'],
            [
                'property_id' => $properties['FMP-2026-0005']->id,
                'organization_id' => $concordOrg->id,
                'buyer_user_id' => $buyer->id,
                'agent_user_id' => $agent->id,
                'lead_id' => $leads[1]->id,
                'agreement_id' => $uttaraAgreement->id,
                'transaction_amount' => 36500000,
                'currency' => 'BDT',
                'deal_type' => 'sale',
                'status' => 'negotiation',
                'closing_notes' => 'Token money terms under review between buyer & Concord legal.',
            ]
        );

        $pendingDeal = Deal::updateOrCreate(
            ['deal_code' => 'DEAL-2026-003'],
            [
                'property_id' => $properties['FMP-2026-0008']->id,
                'organization_id' => $shantaOrg->id,
                'buyer_user_id' => $corporateBuyer->id,
                'agent_user_id' => $agent->id,
                'lead_id' => $leads[6]->id,
                'agreement_id' => $fixedAgreement->id,
                'transaction_amount' => 89000000,
                'currency' => 'BDT',
                'deal_type' => 'sale',
                'status' => 'completed',
                'closing_notes' => 'Corporate residence booking completed.',
                'closed_at' => now()->subDay(),
            ]
        );

        // Append-Only Commission Ledger Entries
        if (! CommissionLedger::where('deal_id', $closedDeal->id)->exists()) {
            CommissionLedger::create([
                'deal_id' => $closedDeal->id,
                'agreement_id' => $uttaraAgreement->id,
                'organization_id' => $concordOrg->id,
                'agent_user_id' => $agent->id,
                'entry_type' => 'accrual',
                'amount' => 100000.00,
                'currency' => 'BDT',
                'status' => 'paid',
                'approved_by' => $sellerOwner->id,
                'approved_at' => now()->subDays(2),
                'paid_at' => now()->subDay(),
                'payout_reference' => 'BEFTN-2026-99182',
                'notes' => '1% commission accrued on DEAL-2026-001 (৳10,000,000).',
                'created_at' => now()->subDays(3),
            ]);

            CommissionLedger::create([
                'deal_id' => $closedDeal->id,
                'agreement_id' => $uttaraAgreement->id,
                'organization_id' => $concordOrg->id,
                'agent_user_id' => $agent->id,
                'entry_type' => 'payout',
                'amount' => 100000.00,
                'currency' => 'BDT',
                'status' => 'paid',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDay(),
                'paid_at' => now()->subDay(),
                'payout_reference' => 'BEFTN-2026-99182',
                'notes' => 'Disbursed to Premier Capital Partners bank account.',
                'created_at' => now()->subDay(),
            ]);
        }

        if (! CommissionLedger::where('deal_id', $pendingDeal->id)->exists()) {
            CommissionLedger::create([
                'deal_id' => $pendingDeal->id,
                'agreement_id' => $fixedAgreement->id,
                'organization_id' => $shantaOrg->id,
                'agent_user_id' => $agent->id,
                'entry_type' => 'accrual',
                'amount' => 450000.00,
                'currency' => 'BDT',
                'status' => 'pending',
                'notes' => 'Fixed success fee awaiting seller finance clearance on DEAL-2026-003.',
                'created_at' => now()->subHours(12),
            ]);
        }

        if (! CommissionLedger::where('deal_id', $negotiationDeal->id)->exists()) {
            CommissionLedger::create([
                'deal_id' => $negotiationDeal->id,
                'agreement_id' => $uttaraAgreement->id,
                'organization_id' => $concordOrg->id,
                'agent_user_id' => $agent->id,
                'entry_type' => 'accrual',
                'amount' => 365000.00,
                'currency' => 'BDT',
                'status' => 'approved',
                'approved_by' => $sellerOwner->id,
                'approved_at' => now()->subHours(2),
                'notes' => 'Provisional 1% accrual pre-approved pending final registration.',
                'created_at' => now()->subHours(5),
            ]);
        }
    }

    private function seedNativeAds(
        User $admin,
        User $sellerOwner,
        User $developerTwo,
        User $agent,
        Organization $concordOrg,
        Organization $shantaOrg,
        Organization $premierAgencyOrg,
        array $properties,
        User $buyer
    ): void {
        $placements = AdPlacement::all()->keyBy('key');

        $heroCampaign = AdCampaign::updateOrCreate(
            ['name' => 'Shanta Pinnacle Waterfront Launch Spotlight', 'organization_id' => $shantaOrg->id],
            [
                'advertiser_user_id' => $developerTwo->id,
                'ad_type' => 'featured_property',
                'billing_model' => 'fixed_slot',
                'budget_bdt' => 105000,
                'spent_bdt' => 42000,
                'daily_cap_bdt' => 3500,
                'targeting_rules' => ['districts' => ['dhaka-district'], 'intents' => ['sell'], 'min_price' => 30000000],
                'frequency_cap_per_user' => 6,
                'starts_at' => now()->subDays(12),
                'ends_at' => now()->addDays(18),
                'approval_status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDays(12),
                'status' => 'active',
            ]
        );

        $bananiCampaign = AdCampaign::updateOrCreate(
            ['name' => 'Banani Sky Penthouse Boost 5X', 'organization_id' => $concordOrg->id],
            [
                'advertiser_user_id' => $sellerOwner->id,
                'ad_type' => 'sponsored_property',
                'billing_model' => 'cpc',
                'budget_bdt' => 45000,
                'spent_bdt' => 12800,
                'daily_cap_bdt' => 1800,
                'targeting_rules' => ['areas' => ['banani', 'gulshan', 'baridhara'], 'intents' => ['sell']],
                'frequency_cap_per_user' => 4,
                'starts_at' => now()->subDays(7),
                'ends_at' => now()->addDays(23),
                'approval_status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDays(7),
                'status' => 'active',
            ]
        );

        $agentCampaign = AdCampaign::updateOrCreate(
            ['name' => 'Premier Capital Commercial Advisory Highlight', 'organization_id' => $premierAgencyOrg->id],
            [
                'advertiser_user_id' => $agent->id,
                'ad_type' => 'sponsored_agent',
                'billing_model' => 'cpm',
                'budget_bdt' => 25000,
                'spent_bdt' => 3200,
                'daily_cap_bdt' => 950,
                'targeting_rules' => ['areas' => ['gulshan', 'motijheel'], 'category_groups' => ['commercial']],
                'frequency_cap_per_user' => 5,
                'starts_at' => now()->subDays(3),
                'ends_at' => now()->addDays(27),
                'approval_status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDays(3),
                'status' => 'active',
            ]
        );

        $heroCreative = AdCreative::updateOrCreate(
            ['campaign_id' => $heroCampaign->id, 'placement_id' => $placements['hero_spotlight']->id],
            [
                'property_id' => $properties['FMP-2026-0008']->id,
                'headline' => 'Shanta Pinnacle & Rangs Waterfront Residences',
                'subheadline' => 'Private elevator opening into a 4,450 sqft double-height living foyer — ৳50 Lac Exclusive Rebate.',
                'badge_label' => 'Featured',
                'cta_text' => 'Book Private Viewing',
                'destination_url' => '/properties/'.$properties['FMP-2026-0008']->slug,
                'is_active' => true,
                'impressions_count' => 1420,
                'clicks_count' => 86,
            ]
        );

        $bananiCreative = AdCreative::updateOrCreate(
            ['campaign_id' => $bananiCampaign->id, 'placement_id' => $placements['search_feed_top']->id],
            [
                'property_id' => $properties['FMP-2026-0002']->id,
                'headline' => 'স্কাই পেন্টহাউস উইথ প্রাইভেট রুফটপ গার্ডেন, ব্লক ডি, বনানী',
                'subheadline' => '৫% স্পেশাল বুকিং ছাড় • কিস্তির সুবিধা আছে',
                'badge_label' => 'Sponsored',
                'cta_text' => 'Explore Penthouse',
                'destination_url' => '/properties/'.$properties['FMP-2026-0002']->slug,
                'is_active' => true,
                'impressions_count' => 940,
                'clicks_count' => 64,
            ]
        );

        $agentCreative = AdCreative::updateOrCreate(
            ['campaign_id' => $agentCampaign->id, 'placement_id' => $placements['detail_sidebar']->id],
            [
                'property_id' => $properties['FMP-2026-0004']->id,
                'headline' => 'Premier Capital Partners — Corporate Leasing & 9.2% Yield Assets',
                'subheadline' => 'Verified Institutional Advisory for Gulshan & Motijheel Commercial Floors.',
                'badge_label' => 'Promoted',
                'cta_text' => 'Consult Broker',
                'destination_url' => '/properties/'.$properties['FMP-2026-0004']->slug,
                'is_active' => true,
                'impressions_count' => 410,
                'clicks_count' => 29,
            ]
        );

        if (! AdImpression::where('creative_id', $heroCreative->id)->exists()) {
            AdImpression::create([
                'campaign_id' => $heroCampaign->id,
                'creative_id' => $heroCreative->id,
                'placement_id' => $placements['hero_spotlight']->id,
                'user_id' => $buyer->id,
                'session_fingerprint' => hash('sha256', 'demo-buyer-session-01'),
                'ip_hash' => hash('sha256', '103.108.140.10'),
                'page_path' => '/',
            ]);

            AdClick::create([
                'campaign_id' => $heroCampaign->id,
                'creative_id' => $heroCreative->id,
                'placement_id' => $placements['hero_spotlight']->id,
                'user_id' => $buyer->id,
                'session_fingerprint' => hash('sha256', 'demo-buyer-session-01'),
                'ip_hash' => hash('sha256', '103.108.140.10'),
                'referrer_path' => '/',
            ]);

            AdImpression::create([
                'campaign_id' => $bananiCampaign->id,
                'creative_id' => $bananiCreative->id,
                'placement_id' => $placements['search_feed_top']->id,
                'user_id' => $buyer->id,
                'session_fingerprint' => hash('sha256', 'demo-buyer-session-02'),
                'ip_hash' => hash('sha256', '103.108.140.11'),
                'page_path' => '/listings',
            ]);
        }
    }

    private function seedPlatformGovernance(
        User $admin,
        User $sellerOwner,
        User $employee,
        User $agent,
        User $buyer,
        Organization $concordOrg,
        array $properties
    ): void {
        if (! PlatformNotification::where('notifiable_id', $employee->id)->exists()) {
            PlatformNotification::create([
                'type' => 'App\\Notifications\\NewLeadAssignedNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $employee->id,
                'organization_id' => $concordOrg->id,
                'channel' => 'in_app',
                'data' => [
                    'title' => 'Urgent Lead Assigned: Zafar Iqbal',
                    'body' => 'Interested in Sky Penthouse (Banani Block D). Callback scheduled today.',
                    'action_url' => '/crm/calls',
                ],
            ]);

            PlatformNotification::create([
                'type' => 'App\\Notifications\\CommissionPaidNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $agent->id,
                'organization_id' => $concordOrg->id,
                'channel' => 'in_app',
                'data' => [
                    'title' => 'Commission Paid: ৳100,000',
                    'body' => 'BEFTN-2026-99182 cleared for DEAL-2026-001.',
                    'action_url' => '/agent/commissions',
                ],
            ]);
        }

        if (! AnalyticsEvent::exists()) {
            AnalyticsEvent::create([
                'user_id' => $buyer->id,
                'session_id' => 'sess_demo_buyer_01',
                'event_name' => 'property_search',
                'active_persona' => 'buyer',
                'route_name' => 'listings.index',
                'district_slug' => 'dhaka-district',
                'properties' => ['intent' => 'buy', 'category' => 'apartment-flat', 'location_slug' => 'uttara', 'results_count' => 4],
            ]);
            AnalyticsEvent::create([
                'user_id' => $buyer->id,
                'session_id' => 'sess_demo_buyer_01',
                'event_name' => 'property_view',
                'active_persona' => 'buyer',
                'route_name' => 'properties.show',
                'division_slug' => 'dhaka',
                'district_slug' => 'dhaka-district',
                'properties' => ['property_id' => $properties['FMP-2026-0001']->id, 'intent' => 'sell', 'price_bdt' => 24500000, 'is_verified' => true],
            ]);
        }

        if (! ConsentRecord::where('user_id', $buyer->id)->exists()) {
            ConsentRecord::create([
                'user_id' => $buyer->id,
                'session_id' => 'sess_demo_buyer_01',
                'consent_type' => 'enquiry_contact',
                'granted' => true,
                'policy_version' => '2026.1',
                'ip_hash' => hash('sha256', '103.108.140.10'),
                'details' => ['channel' => 'web_form'],
            ]);
        }

        if (! AuditLog::exists()) {
            AuditLog::create([
                'actor_user_id' => $admin->id,
                'organization_id' => $concordOrg->id,
                'action' => 'organization.verified',
                'auditable_type' => Organization::class,
                'auditable_id' => $concordOrg->id,
                'old_values' => ['verification_status' => 'pending'],
                'new_values' => ['verification_status' => 'verified'],
                'ip_address' => '103.108.140.1',
                'created_at' => now()->subDays(45),
            ]);

            AuditLog::create([
                'actor_user_id' => $sellerOwner->id,
                'organization_id' => $concordOrg->id,
                'action' => 'commission.approved',
                'auditable_type' => Property::class,
                'auditable_id' => $properties['FMP-2026-0009']->id,
                'old_values' => ['status' => 'pending'],
                'new_values' => ['status' => 'paid', 'amount' => 100000],
                'ip_address' => '103.108.140.12',
                'created_at' => now()->subDay(),
            ]);
        }

        if (! SecurityEvent::exists()) {
            SecurityEvent::create([
                'user_id' => $admin->id,
                'event_type' => 'admin_login_verified',
                'severity' => 'info',
                'ip_address' => '103.108.140.1',
                'context' => ['guard' => 'web', 'platform_role' => 'super_admin'],
            ]);
        }

        ReportComplaint::updateOrCreate(
            [
                'reportable_type' => Property::class,
                'reportable_id' => $properties['FMP-2026-0010']->id,
                'reason' => 'wrong_price',
            ],
            [
                'reporter_user_id' => $buyer->id,
                'description' => 'Asked seller to clarify whether ৳4.75 Cr includes RAJUK transfer fee.',
                'status' => 'resolved',
                'reviewed_by' => $admin->id,
                'resolution_notes' => 'Seller confirmed asking price excludes government transfer stamp duty; noted in description.',
                'resolved_at' => now()->subDays(4),
            ]
        );
    }
}
