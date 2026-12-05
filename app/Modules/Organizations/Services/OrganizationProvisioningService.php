<?php

namespace App\Modules\Organizations\Services;

use App\Models\CrmPipelineStage;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationPermission;
use App\Models\OrganizationRole;
use App\Models\User;
use Illuminate\Support\Str;

class OrganizationProvisioningService
{
    /**
     * Ensure system-level organization roles and default CRM pipeline stages exist.
     */
    public function ensureDefaultsExist(): void
    {
        $this->ensureSystemRolesExist();
        $this->ensureDefaultPipelineStagesExist();
    }

    /**
     * Provision a default Organization and owner OrganizationMember for a seller user.
     */
    public function provisionDefaultOrganization(
        User $user,
        ?string $organizationName = null,
        string $organizationType = 'individual'
    ): Organization {
        $this->ensureDefaultsExist();

        $existingOwned = $user->ownedOrganizations()->first();
        if ($existingOwned) {
            $this->ensureOwnerMembership($existingOwned, $user);

            return $existingOwned;
        }

        $baseName = trim((string) $organizationName);
        if ($baseName === '') {
            $baseName = $user->name.' Properties';
        }

        $slug = $this->generateUniqueSlug($baseName);

        $organization = Organization::create([
            'owner_user_id' => $user->id,
            'name' => $baseName,
            'slug' => $slug,
            'type' => in_array($organizationType, ['individual', 'agency', 'developer'], true) ? $organizationType : 'individual',
            'phone' => $user->phone,
            'email' => $user->email,
            'verification_status' => 'pending',
            'status' => 'active',
        ]);

        $this->ensureOwnerMembership($organization, $user);

        return $organization;
    }

    public function ensureOwnerMembership(Organization $organization, User $owner): OrganizationMember
    {
        $this->ensureSystemRolesExist();

        $ownerRole = OrganizationRole::whereNull('organization_id')
            ->where('slug', 'org_owner')
            ->firstOrFail();

        return OrganizationMember::firstOrCreate(
            [
                'organization_id' => $organization->id,
                'user_id' => $owner->id,
            ],
            [
                'role_id' => $ownerRole->id,
                'job_title' => 'Organization Owner',
                'status' => 'active',
                'invited_by' => $owner->id,
                'invited_at' => now(),
                'joined_at' => now(),
                'receives_round_robin_leads' => true,
            ]
        );
    }

    public function ensureSystemRolesExist(): void
    {
        if (OrganizationRole::whereNull('organization_id')->where('slug', 'org_owner')->exists()) {
            return;
        }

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

        $permissionIds = [];
        foreach ($permissions as $perm) {
            $model = OrganizationPermission::firstOrCreate(
                ['key' => $perm['key']],
                ['group' => $perm['group'], 'label' => $perm['label']]
            );
            $permissionIds[$perm['key']] = $model->id;
        }

        $roles = [
            'org_owner' => [
                'name' => 'Org Owner',
                'description' => 'Full control over organization properties, CRM leads, employees, commissions, and native ads.',
                'permissions' => array_keys($permissionIds),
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

        foreach ($roles as $slug => $data) {
            $role = OrganizationRole::firstOrCreate(
                ['organization_id' => null, 'slug' => $slug],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'permissions_json' => $data['permissions'],
                    'is_system' => true,
                ]
            );

            $role->permissions()->syncWithoutDetaching(
                collect($data['permissions'])->map(fn (string $key) => $permissionIds[$key])->all()
            );
        }
    }

    public function ensureDefaultPipelineStagesExist(): void
    {
        if (CrmPipelineStage::whereNull('organization_id')->exists()) {
            return;
        }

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
            CrmPipelineStage::firstOrCreate(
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

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'organization';
        }

        $slug = $base;
        $counter = 1;
        while (Organization::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
