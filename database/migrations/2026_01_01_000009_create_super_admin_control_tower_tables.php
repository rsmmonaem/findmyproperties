<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Admin Role & Permission Governance
        Schema::create('admin_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 80)->unique();
            $table->string('slug', 80)->unique();
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });

        Schema::create('admin_permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 100)->unique();
            $table->string('group', 60);
            $table->string('label', 150);
            $table->timestamps();
        });

        Schema::create('admin_role_permissions', function (Blueprint $table) {
            $table->foreignUuid('admin_role_id')->constrained('admin_roles')->cascadeOnDelete();
            $table->foreignUuid('admin_permission_id')->constrained('admin_permissions')->cascadeOnDelete();
            $table->primary(['admin_role_id', 'admin_permission_id']);
        });

        Schema::create('admin_user_roles', function (Blueprint $table) {
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('admin_role_id')->constrained('admin_roles')->cascadeOnDelete();
            $table->foreignUuid('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->primary(['user_id', 'admin_role_id']);
        });

        // 2. User Status & Account Control Center
        Schema::create('user_status_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('reason');
            $table->foreignUuid('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->boolean('sessions_revoked')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('user_restrictions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('restriction_type', 40); // suspended, blocked
            $table->text('reason');
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('imposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('lifted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('lifted_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });

        // 3. Transaction Management & Financial Ledger
        Schema::create('idempotency_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('idempotency_key', 120)->unique();
            $table->string('scope', 80);
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('response_payload')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('business_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference', 60)->unique();
            $table->string('transaction_type', 60); // subscription_payment, native_ad_billing, commission_payout, refund, reversal, credit_adjustment
            $table->string('source_module', 60);
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignUuid('deal_id')->nullable()->constrained('deals')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 10)->default('BDT');
            $table->string('direction', 10); // credit, debit
            $table->string('status', 30)->default('pending'); // pending, succeeded, failed, cancelled, refunded, reversed, under_review
            $table->uuid('original_transaction_id')->nullable();
            $table->uuid('reversal_transaction_id')->nullable();
            $table->foreignUuid('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider_reference', 120)->nullable();
            $table->text('reason')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('transacted_at')->useCurrent();
            $table->timestamps();

            $table->index(['status', 'transacted_at']);
            $table->index(['source_module', 'transaction_type']);
            $table->index(['organization_id', 'transacted_at']);
        });

        Schema::create('financial_ledger_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('business_transaction_id')->constrained('business_transactions')->cascadeOnDelete();
            $table->string('account_code', 60); // platform_revenue, ad_receivable, commission_payable, cash_clearing, refund_reserve
            $table->string('entry_type', 10); // debit, credit
            $table->decimal('amount', 14, 2);
            $table->string('currency', 10)->default('BDT');
            $table->text('memo')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['account_code', 'created_at']);
        });

        Schema::create('transaction_reversals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('original_transaction_id')->constrained('business_transactions')->restrictOnDelete();
            $table->foreignUuid('reversal_transaction_id')->constrained('business_transactions')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->text('reason');
            $table->string('status', 30)->default('completed'); // pending_approval, completed, rejected
            $table->foreignUuid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // 4. Dynamic Global Settings, Feature Flags & Dashboard Widgets
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('group', 60);
            $table->string('key', 120)->unique();
            $table->text('value')->nullable();
            $table->string('value_type', 30)->default('string'); // string, boolean, integer, json
            $table->boolean('is_public')->default(false);
            $table->integer('current_version')->default(1);
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('group');
        });

        Schema::create('setting_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('platform_setting_id')->constrained('platform_settings')->cascadeOnDelete();
            $table->integer('version');
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['platform_setting_id', 'version']);
        });

        Schema::create('feature_flags', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 100)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->jsonb('rollout_rules')->nullable();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('dashboard_widgets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 100)->unique();
            $table->string('title', 150);
            $table->string('category', 60); // overview, users, properties, crm, agents, finance, ads, traffic, health
            $table->string('chart_type', 30)->default('line'); // kpi, line, bar, donut, area, progress, list
            $table->integer('sort_order')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->jsonb('config')->nullable();
            $table->timestamps();
        });

        // 5. GTM & Tracking Configuration Center
        Schema::create('gtm_configurations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('environment', 30)->unique(); // local, staging, production
            $table->boolean('is_enabled')->default(false);
            $table->string('container_id', 32)->nullable();
            $table->string('domain_mapping', 255)->nullable();
            $table->boolean('consent_required')->default(true);
            $table->jsonb('approved_events')->nullable();
            $table->integer('version')->default(1);
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('gtm_configuration_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gtm_configuration_id')->constrained('gtm_configurations')->cascadeOnDelete();
            $table->integer('version');
            $table->jsonb('snapshot');
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gtm_configuration_versions');
        Schema::dropIfExists('gtm_configurations');
        Schema::dropIfExists('dashboard_widgets');
        Schema::dropIfExists('feature_flags');
        Schema::dropIfExists('setting_versions');
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('transaction_reversals');
        Schema::dropIfExists('financial_ledger_entries');
        Schema::dropIfExists('business_transactions');
        Schema::dropIfExists('idempotency_records');
        Schema::dropIfExists('user_restrictions');
        Schema::dropIfExists('user_status_history');
        Schema::dropIfExists('admin_user_roles');
        Schema::dropIfExists('admin_role_permissions');
        Schema::dropIfExists('admin_permissions');
        Schema::dropIfExists('admin_roles');
    }
};
