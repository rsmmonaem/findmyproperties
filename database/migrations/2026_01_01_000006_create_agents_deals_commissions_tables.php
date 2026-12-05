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
        Schema::create('agent_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('primary_district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->string('agency_name')->nullable();
            $table->string('license_number', 80)->nullable();
            $table->unsignedSmallInteger('years_experience')->default(0);
            $table->jsonb('service_area_ids')->nullable();
            $table->jsonb('specializations')->nullable();
            $table->text('bio')->nullable();
            $table->string('verification_status', 20)->default('pending');
            $table->decimal('rating_avg', 3, 2)->default(0.00);
            $table->unsignedInteger('deals_closed_count')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index(['verification_status', 'primary_district_id']);
        });

        Schema::create('agent_customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('buyer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_type', 20)->default('buyer');
            $table->string('name');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->bigInteger('budget_min')->nullable();
            $table->bigInteger('budget_max')->nullable();
            $table->foreignUuid('preferred_area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->text('requirements_notes')->nullable();
            $table->boolean('is_shared_with_seller')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['agent_user_id', 'status', 'created_at']);
            $table->index(['preferred_area_id', 'status']);
        });

        Schema::create('seller_agent_relationships', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('agent_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->boolean('can_publish_listings')->default(false);
            $table->boolean('can_receive_leads')->default(true);
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'agent_user_id']);
            $table->index(['agent_user_id', 'status']);
        });

        Schema::create('commission_agreements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('agreement_code', 30)->unique();
            $table->foreignUuid('relationship_id')->nullable()->constrained('seller_agent_relationships')->nullOnDelete();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('agent_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('agreement_type', 20);
            $table->decimal('rate_or_amount', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('terms_summary')->nullable();
            $table->foreignUuid('signed_by_seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'agent_user_id', 'status'], 'comm_agreements_org_agent_status_idx');
        });

        Schema::create('deals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('deal_code', 30)->unique();
            $table->foreignUuid('property_id')->constrained('properties')->restrictOnDelete();
            $table->foreignUuid('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->foreignUuid('buyer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('agent_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignUuid('agreement_id')->nullable()->constrained('commission_agreements')->nullOnDelete();
            $table->bigInteger('transaction_amount');
            $table->char('currency', 3)->default('BDT');
            $table->string('deal_type', 20)->default('sale');
            $table->string('status', 20)->default('open');
            $table->text('closing_notes')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['agent_user_id', 'status']);
        });

        Schema::create('commission_ledger', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('deal_id')->constrained('deals')->restrictOnDelete();
            $table->foreignUuid('agreement_id')->nullable()->constrained('commission_agreements')->nullOnDelete();
            $table->foreignUuid('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->foreignUuid('agent_user_id')->constrained('users')->restrictOnDelete();
            $table->string('entry_type', 20);
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3)->default('BDT');
            $table->string('status', 20)->default('pending');
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payout_reference', 80)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['agent_user_id', 'status', 'created_at']);
            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['deal_id', 'entry_type']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE commission_agreements ADD CONSTRAINT comm_agreements_type_check CHECK (agreement_type IN ('percentage', 'fixed', 'tiered'))");
            DB::statement("ALTER TABLE commission_agreements ADD CONSTRAINT comm_agreements_status_check CHECK (status IN ('pending', 'active', 'expired', 'terminated'))");
            DB::statement("ALTER TABLE deals ADD CONSTRAINT deals_status_check CHECK (status IN ('open', 'negotiation', 'completed', 'cancelled'))");
            DB::statement('ALTER TABLE deals ADD CONSTRAINT deals_transaction_amount_check CHECK (transaction_amount > 0)');
            DB::statement("ALTER TABLE commission_ledger ADD CONSTRAINT comm_ledger_entry_type_check CHECK (entry_type IN ('accrual', 'adjustment', 'refund', 'payout'))");
            DB::statement("ALTER TABLE commission_ledger ADD CONSTRAINT comm_ledger_status_check CHECK (status IN ('pending', 'approved', 'paid', 'cancelled'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commission_ledger');
        Schema::dropIfExists('deals');
        Schema::dropIfExists('commission_agreements');
        Schema::dropIfExists('seller_agent_relationships');
        Schema::dropIfExists('agent_customers');
        Schema::dropIfExists('agent_profiles');
    }
};
