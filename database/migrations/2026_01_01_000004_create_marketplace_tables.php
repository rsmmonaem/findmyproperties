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
        Schema::create('property_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('parent_id')->nullable();
            $table->string('group_type', 30);
            $table->string('name_en', 100);
            $table->string('name_bn', 100)->nullable();
            $table->string('slug', 120)->unique();
            $table->string('icon', 60)->nullable();
            $table->jsonb('attribute_schema')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['group_type', 'is_active', 'sort_order']);
        });

        Schema::table('property_categories', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('property_categories')->nullOnDelete();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference_code', 30)->unique();
            $table->foreignUuid('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->foreignUuid('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('category_id')->constrained('property_categories')->restrictOnDelete();
            $table->string('intent', 20);
            $table->string('title');
            $table->string('title_bn')->nullable();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('description_bn')->nullable();
            $table->bigInteger('asking_price');
            $table->char('currency', 3)->default('BDT');
            $table->boolean('negotiable')->default(false);
            $table->decimal('price_per_sqft', 12, 2)->nullable();
            $table->decimal('service_charge', 12, 2)->nullable();
            $table->decimal('size_value', 12, 2);
            $table->string('size_unit', 20)->default('sqft');
            $table->unsignedSmallInteger('bedrooms')->nullable();
            $table->unsignedSmallInteger('bathrooms')->nullable();
            $table->unsignedSmallInteger('balconies')->nullable();
            $table->integer('floor_number')->nullable();
            $table->integer('total_floors')->nullable();
            $table->unsignedSmallInteger('parking_spaces')->nullable();
            $table->string('furnishing_status', 30)->nullable();
            $table->string('construction_status', 30)->nullable();
            $table->string('facing', 30)->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('verification_status', 30)->default('pending');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_sponsored')->default(false);
            $table->boolean('is_direct_owner')->default(false);
            $table->boolean('is_rajuk_approved')->default(false);
            $table->foreignUuid('area_id')->constrained('areas')->restrictOnDelete();
            $table->foreignUuid('locality_id')->nullable()->constrained('localities')->nullOnDelete();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->unsignedBigInteger('enquiries_count')->default(0);
            $table->unsignedBigInteger('saves_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'intent', 'area_id', 'asking_price']);
            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['category_id', 'status']);
            $table->index(['is_featured', 'is_sponsored', 'published_at']);
            $table->index(['verification_status', 'status']);
        });

        Schema::create('property_locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('property_id')->unique()->constrained('properties')->cascadeOnDelete();
            $table->foreignUuid('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->foreignUuid('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignUuid('upazila_id')->nullable()->constrained('upazilas')->nullOnDelete();
            $table->foreignUuid('area_id')->constrained('areas')->restrictOnDelete();
            $table->foreignUuid('locality_id')->nullable()->constrained('localities')->nullOnDelete();
            $table->string('road_no', 100)->nullable();
            $table->string('house_no', 100)->nullable();
            $table->string('block_sector', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->text('formatted_address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();

            $table->index(['division_id', 'district_id', 'area_id']);
        });

        Schema::create('property_attributes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('attribute_key', 80);
            $table->text('attribute_value')->nullable();
            $table->jsonb('attribute_json')->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'attribute_key']);
            $table->index('attribute_key');
        });

        Schema::create('property_media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('media_type', 30)->default('photo');
            $table->string('disk', 30)->default('public');
            $table->text('path');
            $table->text('thumbnail_path')->nullable();
            $table->string('caption')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['property_id', 'media_type', 'sort_order']);
        });

        Schema::create('property_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignUuid('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('document_type', 50);
            $table->string('storage_disk', 30)->default('private');
            $table->string('storage_key');
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('verification_status', 20)->default('pending');
            $table->foreignUuid('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('reviewer_notes')->nullable();
            $table->timestamps();

            $table->index(['property_id', 'verification_status']);
        });

        Schema::create('listing_status_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignUuid('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('reason')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['property_id', 'created_at']);
        });

        Schema::create('saved_properties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'property_id']);
            $table->index('property_id');
        });

        Schema::create('buyer_requirements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference_code', 30)->unique();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('property_categories')->nullOnDelete();
            $table->foreignUuid('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->foreignUuid('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->string('intent', 20)->default('buy');
            $table->string('title');
            $table->text('description')->nullable();
            $table->bigInteger('budget_min')->nullable();
            $table->bigInteger('budget_max');
            $table->decimal('min_size_sqft', 12, 2)->nullable();
            $table->decimal('max_size_sqft', 12, 2)->nullable();
            $table->unsignedSmallInteger('min_bedrooms')->nullable();
            $table->unsignedSmallInteger('min_bathrooms')->nullable();
            $table->string('preferred_facing', 30)->nullable();
            $table->string('payment_method', 30)->default('cash_or_loan');
            $table->string('urgency', 20)->default('normal');
            $table->string('privacy_level', 30)->default('anonymized_public');
            $table->string('status', 20)->default('active');
            $table->timestamp('needed_by')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'intent', 'area_id', 'budget_max']);
            $table->index(['user_id', 'status']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE property_categories ADD CONSTRAINT property_categories_group_type_check CHECK (group_type IN ('residential', 'commercial', 'land'))");
            DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_intent_check CHECK (intent IN ('buy', 'sell', 'rent', 'lease', 'roommate'))");
            DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_size_unit_check CHECK (size_unit IN ('sqft', 'katha', 'decimal', 'bigha', 'acre'))");
            DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_status_check CHECK (status IN ('draft', 'pending_review', 'published', 'rejected', 'paused', 'sold', 'rented', 'expired', 'archived'))");
            DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_verification_status_check CHECK (verification_status IN ('pending', 'verified', 'rejected'))");
            DB::statement('ALTER TABLE properties ADD CONSTRAINT properties_asking_price_check CHECK (asking_price >= 0)');
            DB::statement('ALTER TABLE properties ADD CONSTRAINT properties_size_value_check CHECK (size_value > 0)');

            $hasPostgis = (bool) DB::selectOne("SELECT 1 FROM pg_extension WHERE extname = 'postgis'");

            DB::statement('ALTER TABLE properties ADD COLUMN search_vector TSVECTOR');
            DB::statement('CREATE INDEX properties_search_vector_gin ON properties USING GIN (search_vector)');
            DB::statement('CREATE INDEX properties_title_trgm_gin ON properties USING GIN (title gin_trgm_ops)');

            if ($hasPostgis) {
                DB::statement('ALTER TABLE properties ADD COLUMN geo_point GEOGRAPHY(Point, 4326)');
                DB::statement('CREATE INDEX properties_geo_point_gist ON properties USING GIST (geo_point)');
                DB::statement('ALTER TABLE property_locations ADD COLUMN coordinates GEOGRAPHY(Point, 4326)');
                DB::statement('CREATE INDEX property_locations_coordinates_gist ON property_locations USING GIST (coordinates)');

                DB::statement(<<<'SQL'
                    CREATE OR REPLACE FUNCTION fmp_sync_properties_geo_and_fts()
                    RETURNS trigger AS $$
                    BEGIN
                        IF NEW.latitude IS NOT NULL AND NEW.longitude IS NOT NULL THEN
                            NEW.geo_point := ST_SetSRID(ST_MakePoint(NEW.longitude::double precision, NEW.latitude::double precision), 4326)::geography;
                        ELSE
                            NEW.geo_point := NULL;
                        END IF;

                        NEW.search_vector :=
                            setweight(to_tsvector('english', coalesce(NEW.title, '') || ' ' || coalesce(NEW.reference_code, '')), 'A') ||
                            setweight(to_tsvector('simple', coalesce(NEW.title_bn, '') || ' ' || coalesce(NEW.address, '')), 'B') ||
                            setweight(to_tsvector('english', coalesce(NEW.description, '')), 'C');

                        RETURN NEW;
                    END;
                    $$ LANGUAGE plpgsql;
                SQL);

                DB::statement('CREATE TRIGGER properties_sync_geo_and_fts BEFORE INSERT OR UPDATE OF title, title_bn, reference_code, address, description, latitude, longitude ON properties FOR EACH ROW EXECUTE FUNCTION fmp_sync_properties_geo_and_fts()');

                DB::statement(<<<'SQL'
                    CREATE OR REPLACE FUNCTION fmp_sync_property_location_coordinates()
                    RETURNS trigger AS $$
                    BEGIN
                        IF NEW.latitude IS NOT NULL AND NEW.longitude IS NOT NULL THEN
                            NEW.coordinates := ST_SetSRID(ST_MakePoint(NEW.longitude::double precision, NEW.latitude::double precision), 4326)::geography;
                        ELSE
                            NEW.coordinates := NULL;
                        END IF;
                        RETURN NEW;
                    END;
                    $$ LANGUAGE plpgsql;
                SQL);

                DB::statement('CREATE TRIGGER property_locations_sync_coordinates BEFORE INSERT OR UPDATE OF latitude, longitude ON property_locations FOR EACH ROW EXECUTE FUNCTION fmp_sync_property_location_coordinates()');
            } else {
                DB::statement(<<<'SQL'
                    CREATE OR REPLACE FUNCTION fmp_sync_properties_geo_and_fts()
                    RETURNS trigger AS $$
                    BEGIN
                        NEW.search_vector :=
                            setweight(to_tsvector('english', coalesce(NEW.title, '') || ' ' || coalesce(NEW.reference_code, '')), 'A') ||
                            setweight(to_tsvector('simple', coalesce(NEW.title_bn, '') || ' ' || coalesce(NEW.address, '')), 'B') ||
                            setweight(to_tsvector('english', coalesce(NEW.description, '')), 'C');

                        RETURN NEW;
                    END;
                    $$ LANGUAGE plpgsql;
                SQL);

                DB::statement('CREATE TRIGGER properties_sync_geo_and_fts BEFORE INSERT OR UPDATE OF title, title_bn, reference_code, address, description, latitude, longitude ON properties FOR EACH ROW EXECUTE FUNCTION fmp_sync_properties_geo_and_fts()');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buyer_requirements');
        Schema::dropIfExists('saved_properties');
        Schema::dropIfExists('listing_status_history');
        Schema::dropIfExists('property_documents');
        Schema::dropIfExists('property_media');
        Schema::dropIfExists('property_attributes');
        Schema::dropIfExists('property_locations');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('property_categories');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS fmp_sync_property_location_coordinates()');
            DB::statement('DROP FUNCTION IF EXISTS fmp_sync_properties_geo_and_fts()');
        }
    }
};
