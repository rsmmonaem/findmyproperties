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
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('full_name_bn')->nullable();
            $table->string('nid_number_masked', 30)->nullable();
            $table->string('whatsapp_number', 30)->nullable();
            $table->string('occupation', 120)->nullable();
            $table->text('bio')->nullable();
            $table->string('city', 80)->nullable();
            $table->jsonb('preferences_json')->nullable();
            $table->timestamps();
        });

        Schema::create('user_personas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('persona', 20);
            $table->string('status', 20)->default('active');
            $table->unsignedSmallInteger('completion_pct')->default(0);
            $table->timestamp('activated_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'persona']);
            $table->index(['persona', 'status']);
        });

        Schema::create('persona_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('from_persona', 20)->nullable();
            $table->string('to_persona', 20);
            $table->string('action', 30);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('user_verifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('persona', 20)->nullable();
            $table->string('document_type', 40);
            $table->string('document_number_masked', 50)->nullable();
            $table->string('storage_disk', 30)->default('private');
            $table->string('storage_key');
            $table->string('status', 20)->default('pending');
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE user_personas ADD CONSTRAINT user_personas_persona_check CHECK (persona IN ('buyer', 'seller', 'agent'))");
            DB::statement("ALTER TABLE user_personas ADD CONSTRAINT user_personas_status_check CHECK (status IN ('active', 'suspended'))");
            DB::statement("ALTER TABLE user_verifications ADD CONSTRAINT user_verifications_status_check CHECK (status IN ('pending', 'verified', 'rejected'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_verifications');
        Schema::dropIfExists('persona_history');
        Schema::dropIfExists('user_personas');
        Schema::dropIfExists('user_profiles');
    }
};
