<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type', 30)->default('individual');
            $table->string('logo_path')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('trade_license_number', 80)->nullable();
            $table->string('rehab_membership_number', 80)->nullable();
            $table->text('description')->nullable();
            $table->string('verification_status', 20)->default('pending');
            $table->foreignUuid('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index('owner_user_id');
            $table->index(['verification_status', 'status']);
            $table->index('type');
        });

        Schema::create('organization_permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 100)->unique();
            $table->string('group', 50);
            $table->string('label', 120);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('group');
        });

        Schema::create('organization_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable()->constrained('organizations')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('slug', 80);
            $table->text('description')->nullable();
            $table->jsonb('permissions_json')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['organization_id', 'slug']);
        });

        Schema::create('organization_role_permission', function (Blueprint $table) {
            $table->foreignUuid('role_id')->constrained('organization_roles')->cascadeOnDelete();
            $table->foreignUuid('permission_id')->constrained('organization_permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('organization_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('role_id')->constrained('organization_roles')->restrictOnDelete();
            $table->string('job_title', 80)->nullable();
            $table->string('status', 20)->default('active');
            $table->jsonb('permissions_json')->nullable();
            $table->foreignUuid('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->boolean('receives_round_robin_leads')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);
            $table->index(['organization_id', 'status', 'created_at']);
            $table->index('user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_type_check CHECK (type IN ('individual', 'agency', 'developer'))");
            DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_verification_status_check CHECK (verification_status IN ('pending', 'verified', 'rejected'))");
            DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_status_check CHECK (status IN ('active', 'suspended'))");
            DB::statement('CREATE UNIQUE INDEX organization_roles_global_slug_unique ON organization_roles (slug) WHERE organization_id IS NULL');
            DB::statement("ALTER TABLE organization_members ADD CONSTRAINT organization_members_status_check CHECK (status IN ('invited', 'active', 'deactivated'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organization_members');
        Schema::dropIfExists('organization_role_permission');
        Schema::dropIfExists('organization_roles');
        Schema::dropIfExists('organization_permissions');
        Schema::dropIfExists('organizations');
    }
};
