<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The live database already has the PSGC location tables. This migration only creates them
 * when they are missing, such as on a fresh test database, and never drops or rebuilds them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('regions')) {
            Schema::create('regions', function (Blueprint $table) {
                $table->increments('id');
                $table->char('code', 10)->unique('uq_regions_code');
                $table->string('name', 100);
                $table->string('old_name', 100)->nullable();
            });
        }

        if (! Schema::hasTable('provinces')) {
            Schema::create('provinces', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('region_id');
                $table->char('code', 10)->unique('uq_provinces_code');
                $table->string('name', 100);
                $table->string('old_name', 100)->nullable();
                $table->index('region_id', 'idx_provinces_region_id');
            });
        }

        if (! Schema::hasTable('special_areas')) {
            Schema::create('special_areas', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('region_id');
                $table->char('code', 10)->unique('uq_special_areas_code');
                $table->string('name', 100);
                $table->string('old_name', 100)->nullable();
                $table->index('region_id', 'idx_special_areas_region_id');
            });
        }

        if (! Schema::hasTable('cities')) {
            Schema::create('cities', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('region_id');
                $table->unsignedInteger('province_id')->nullable();
                $table->unsignedInteger('special_area_id')->nullable();
                $table->char('code', 10)->unique('uq_cities_code');
                $table->string('name', 100);
                $table->string('old_name', 100)->nullable();
                $table->index('region_id', 'idx_cities_region_id');
                $table->index('province_id', 'idx_cities_province_id');
                $table->index('special_area_id', 'idx_cities_special_area_id');
            });

            DB::statement('ALTER TABLE cities ADD CONSTRAINT cities_chk_1 CHECK (((province_id is null and special_area_id is null) or (province_id is not null and special_area_id is null) or (province_id is null and special_area_id is not null)))');
        }

        if (! Schema::hasTable('municipalities')) {
            Schema::create('municipalities', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('region_id');
                $table->unsignedInteger('province_id')->nullable();
                $table->unsignedInteger('special_area_id')->nullable();
                $table->char('code', 10)->unique('uq_municipalities_code');
                $table->string('name', 100);
                $table->string('old_name', 100)->nullable();
                $table->index('region_id', 'idx_municipalities_region_id');
                $table->index('province_id', 'idx_municipalities_province_id');
                $table->index('special_area_id', 'idx_municipalities_special_area_id');
            });

            DB::statement('ALTER TABLE municipalities ADD CONSTRAINT municipalities_chk_1 CHECK (((province_id is null and special_area_id is null) or (province_id is not null and special_area_id is null) or (province_id is null and special_area_id is not null)))');
        }

        if (! Schema::hasTable('sub_municipalities')) {
            Schema::create('sub_municipalities', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('city_id');
                $table->char('code', 10)->unique('uq_sub_municipalities_code');
                $table->string('name', 100);
                $table->string('old_name', 100)->nullable();
                $table->index('city_id', 'idx_sub_municipalities_city_id');
            });
        }

        if (! Schema::hasTable('barangays')) {
            Schema::create('barangays', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('municipality_id')->nullable();
                $table->unsignedInteger('city_id')->nullable();
                $table->unsignedInteger('sub_municipality_id')->nullable();
                $table->char('code', 10)->unique('uq_barangays_code');
                $table->string('name', 100);
                $table->string('old_name', 100)->nullable();
                $table->index('municipality_id', 'idx_barangays_municipality_id');
                $table->index('city_id', 'idx_barangays_city_id');
                $table->index('sub_municipality_id', 'idx_barangays_sub_municipality_id');
            });

            DB::statement('ALTER TABLE barangays ADD CONSTRAINT barangays_chk_1 CHECK ((((municipality_id is not null) + (city_id is not null) + (sub_municipality_id is not null)) = 1))');
        }
    }

    public function down(): void
    {
        // Intentionally left blank. These tables may already hold the official location list.
    }
};
