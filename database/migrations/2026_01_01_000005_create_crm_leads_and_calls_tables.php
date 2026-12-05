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
        Schema::create('crm_pipeline_stages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable()->constrained('organizations')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('slug', 80);
            $table->string('color_hex', 7)->default('#00A859');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_terminal')->default(false);
            $table->boolean('is_won')->default(false);
            $table->timestamps();

            $table->unique(['organization_id', 'slug']);
            $table->index(['organization_id', 'sort_order']);
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignUuid('buyer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('assigned_employee_id')->nullable()->constrained('organization_members')->nullOnDelete();
            $table->foreignUuid('assigned_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->string('customer_email')->nullable();
            $table->text('message')->nullable();
            $table->string('preferred_contact', 20)->default('phone');
            $table->string('source', 40)->default('property_enquiry');
            $table->foreignUuid('stage_id')->constrained('crm_pipeline_stages')->restrictOnDelete();
            $table->string('priority', 20)->default('medium');
            $table->bigInteger('estimated_budget')->nullable();
            $table->timestamp('next_follow_up_at')->nullable();
            $table->timestamp('last_contacted_at')->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->string('utm_content', 100)->nullable();
            $table->string('utm_term', 100)->nullable();
            $table->boolean('consent_given')->default(true);
            $table->timestamp('consent_given_at')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'stage_id', 'assigned_employee_id'], 'leads_org_stage_emp_idx');
            $table->index(['organization_id', 'status', 'created_at'], 'leads_org_status_created_idx');
            $table->index(['organization_id', 'customer_phone'], 'leads_org_phone_idx');
            $table->index(['property_id', 'created_at']);
            $table->index('next_follow_up_at');
        });

        Schema::create('lead_attributions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('lead_id')->unique()->constrained('leads')->cascadeOnDelete();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->string('utm_term', 100)->nullable();
            $table->string('utm_content', 100)->nullable();
            $table->string('landing_page')->nullable();
            $table->string('referrer_url')->nullable();
            $table->jsonb('first_touch')->nullable();
            $table->jsonb('last_touch')->nullable();
            $table->timestamps();
        });

        Schema::create('lead_activities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 50);
            $table->jsonb('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['lead_id', 'created_at']);
            $table->index(['organization_id', 'created_at']);
        });

        Schema::create('call_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignUuid('assigned_employee_id')->nullable()->constrained('organization_members')->nullOnDelete();
            $table->timestamp('scheduled_at');
            $table->string('status', 20)->default('scheduled');
            $table->string('outcome', 50)->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->text('notes')->nullable();
            $table->string('next_action', 80)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'scheduled_at'], 'call_tasks_org_status_sched_idx');
            $table->index(['organization_id', 'status', 'created_at'], 'call_tasks_org_status_created_idx');
            $table->index(['assigned_employee_id', 'status', 'scheduled_at'], 'call_tasks_emp_status_sched_idx');
        });

        Schema::create('follow_up_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignUuid('assigned_employee_id')->nullable()->constrained('organization_members')->nullOnDelete();
            $table->string('title');
            $table->string('channel', 30)->default('call');
            $table->timestamp('due_at');
            $table->string('priority', 20)->default('medium');
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'due_at']);
            $table->index(['assigned_employee_id', 'status', 'due_at']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignUuid('assigned_employee_id')->nullable()->constrained('organization_members')->nullOnDelete();
            $table->string('type', 30)->default('property_visit');
            $table->timestamp('scheduled_at');
            $table->string('location')->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'scheduled_at']);
            $table->index(['property_id', 'scheduled_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX crm_pipeline_stages_global_slug_unique ON crm_pipeline_stages (slug) WHERE organization_id IS NULL');
            DB::statement("ALTER TABLE leads ADD CONSTRAINT leads_priority_check CHECK (priority IN ('low', 'medium', 'high', 'urgent'))");
            DB::statement("ALTER TABLE leads ADD CONSTRAINT leads_status_check CHECK (status IN ('open', 'converted', 'lost', 'archived'))");
            DB::statement("ALTER TABLE call_tasks ADD CONSTRAINT call_tasks_status_check CHECK (status IN ('scheduled', 'pending', 'completed', 'missed', 'cancelled'))");
            DB::statement("ALTER TABLE follow_up_tasks ADD CONSTRAINT follow_up_tasks_status_check CHECK (status IN ('pending', 'completed', 'overdue', 'cancelled'))");
            DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_status_check CHECK (status IN ('scheduled', 'confirmed', 'completed', 'rescheduled', 'cancelled', 'no_show'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('follow_up_tasks');
        Schema::dropIfExists('call_tasks');
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('lead_attributions');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('crm_pipeline_stages');
    }
};
