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
        Schema::create('ad_placements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 60)->unique();
            $table->string('name', 120);
            $table->string('ad_type', 40);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('max_slots')->default(3);
            $table->decimal('daily_base_price_bdt', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ad_campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable()->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('advertiser_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('ad_type', 40);
            $table->string('billing_model', 20)->default('fixed_slot');
            $table->decimal('budget_bdt', 12, 2);
            $table->decimal('spent_bdt', 12, 2)->default(0);
            $table->decimal('daily_cap_bdt', 10, 2)->nullable();
            $table->jsonb('targeting_rules')->nullable();
            $table->unsignedSmallInteger('frequency_cap_per_user')->default(5);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('approval_status', 20)->default('pending');
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['approval_status', 'status', 'starts_at', 'ends_at'], 'ad_campaigns_active_window_idx');
        });

        Schema::create('ad_creatives', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('ad_campaigns')->cascadeOnDelete();
            $table->foreignUuid('placement_id')->constrained('ad_placements')->restrictOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('headline');
            $table->text('subheadline')->nullable();
            $table->string('badge_label', 40)->default('Sponsored');
            $table->string('cta_text', 50)->default('View Details');
            $table->text('image_path')->nullable();
            $table->string('destination_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('impressions_count')->default(0);
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->timestamps();

            $table->index(['campaign_id', 'placement_id', 'is_active']);
        });

        Schema::create('ad_impressions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('ad_campaigns')->cascadeOnDelete();
            $table->foreignUuid('creative_id')->constrained('ad_creatives')->cascadeOnDelete();
            $table->foreignUuid('placement_id')->constrained('ad_placements')->restrictOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_fingerprint', 64);
            $table->string('ip_hash', 64)->nullable();
            $table->string('page_path')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['creative_id', 'session_fingerprint', 'created_at'], 'ad_impressions_dedup_idx');
            $table->index(['campaign_id', 'created_at']);
        });

        Schema::create('ad_clicks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('ad_campaigns')->cascadeOnDelete();
            $table->foreignUuid('creative_id')->constrained('ad_creatives')->cascadeOnDelete();
            $table->foreignUuid('placement_id')->constrained('ad_placements')->restrictOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_fingerprint', 64);
            $table->string('ip_hash', 64)->nullable();
            $table->string('referrer_path')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['creative_id', 'session_fingerprint', 'created_at'], 'ad_clicks_dedup_idx');
            $table->index(['campaign_id', 'created_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE ad_campaigns ADD CONSTRAINT ad_campaigns_type_check CHECK (ad_type IN ('featured_property', 'sponsored_property', 'promoted_seller', 'sponsored_agent', 'buyer_requirement_promo'))");
            DB::statement("ALTER TABLE ad_campaigns ADD CONSTRAINT ad_campaigns_approval_check CHECK (approval_status IN ('pending', 'approved', 'rejected'))");
            DB::statement("ALTER TABLE ad_campaigns ADD CONSTRAINT ad_campaigns_status_check CHECK (status IN ('draft', 'pending', 'active', 'paused', 'completed', 'rejected'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ad_clicks');
        Schema::dropIfExists('ad_impressions');
        Schema::dropIfExists('ad_creatives');
        Schema::dropIfExists('ad_campaigns');
        Schema::dropIfExists('ad_placements');
    }
};
