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
        Schema::create('countries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->char('code', 2)->unique();
            $table->string('slug', 80)->unique();
            $table->string('name_en', 100);
            $table->string('name_bn', 100)->nullable();
            $table->char('currency_code', 3)->default('BDT');
            $table->string('phone_code', 10)->default('+880');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('divisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->constrained('countries')->restrictOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('name_en', 100);
            $table->string('name_bn', 100);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['country_id', 'is_active', 'sort_order']);
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('division_id')->constrained('divisions')->restrictOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('name_en', 100);
            $table->string('name_bn', 100);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['division_id', 'is_active', 'sort_order']);
        });

        Schema::create('upazilas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('district_id')->constrained('districts')->restrictOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('name_en', 120);
            $table->string('name_bn', 120);
            $table->string('type', 30)->default('thana');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['district_id', 'is_active', 'sort_order']);
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('upazila_id')->constrained('upazilas')->restrictOnDelete();
            $table->foreignUuid('district_id')->constrained('districts')->restrictOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('name_en', 120);
            $table->string('name_bn', 120);
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['district_id', 'is_popular', 'is_active']);
            $table->index(['upazila_id', 'is_active']);
        });

        Schema::create('localities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('area_id')->constrained('areas')->restrictOnDelete();
            $table->string('slug', 140);
            $table->string('name_en', 140);
            $table->string('name_bn', 140)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['area_id', 'slug']);
            $table->index(['area_id', 'is_active']);
        });

        if (DB::getDriverName() === 'pgsql') {
            $hasPostgis = (bool) DB::selectOne("SELECT 1 FROM pg_extension WHERE extname = 'postgis'");
            if ($hasPostgis) {
                DB::statement(<<<'SQL'
                    CREATE OR REPLACE FUNCTION fmp_sync_centroid_geography()
                    RETURNS trigger AS $$
                    BEGIN
                        IF NEW.latitude IS NOT NULL AND NEW.longitude IS NOT NULL THEN
                            NEW.centroid := ST_SetSRID(ST_MakePoint(NEW.longitude::double precision, NEW.latitude::double precision), 4326)::geography;
                        ELSE
                            NEW.centroid := NULL;
                        END IF;
                        RETURN NEW;
                    END;
                    $$ LANGUAGE plpgsql;
                SQL);
            }

            foreach (['divisions', 'districts', 'upazilas', 'areas', 'localities'] as $locTable) {
                if ($hasPostgis) {
                    DB::statement("ALTER TABLE {$locTable} ADD COLUMN centroid GEOGRAPHY(Point, 4326)");
                    DB::statement("CREATE INDEX {$locTable}_centroid_gist ON {$locTable} USING GIST (centroid)");
                    DB::statement("CREATE TRIGGER {$locTable}_sync_centroid BEFORE INSERT OR UPDATE OF latitude, longitude ON {$locTable} FOR EACH ROW EXECUTE FUNCTION fmp_sync_centroid_geography()");
                }
                DB::statement("CREATE INDEX {$locTable}_name_en_trgm_idx ON {$locTable} USING GIN (name_en gin_trgm_ops)");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('localities');
        Schema::dropIfExists('areas');
        Schema::dropIfExists('upazilas');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('countries');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS fmp_sync_centroid_geography()');
        }
    }
};
