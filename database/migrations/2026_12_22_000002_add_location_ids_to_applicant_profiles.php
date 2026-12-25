<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicant_profiles', function (Blueprint $table) {
            $table->unsignedInteger('region_id')->nullable()->after('province');
            $table->unsignedInteger('province_id')->nullable()->after('region_id');
            $table->unsignedInteger('special_area_id')->nullable()->after('province_id');
            $table->unsignedInteger('municipality_id')->nullable()->after('special_area_id');
            $table->unsignedInteger('city_id')->nullable()->after('municipality_id');
            $table->unsignedInteger('sub_municipality_id')->nullable()->after('city_id');
            $table->unsignedInteger('barangay_id')->nullable()->after('sub_municipality_id');

            $table->foreign('region_id')->references('id')->on('regions')->nullOnDelete();
            $table->foreign('province_id')->references('id')->on('provinces')->nullOnDelete();
            $table->foreign('special_area_id')->references('id')->on('special_areas')->nullOnDelete();
            $table->foreign('municipality_id')->references('id')->on('municipalities')->nullOnDelete();
            $table->foreign('city_id')->references('id')->on('cities')->nullOnDelete();
            $table->foreign('sub_municipality_id')->references('id')->on('sub_municipalities')->nullOnDelete();
            $table->foreign('barangay_id')->references('id')->on('barangays')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('applicant_profiles', function (Blueprint $table) {
            $table->dropForeign(['region_id']);
            $table->dropForeign(['province_id']);
            $table->dropForeign(['special_area_id']);
            $table->dropForeign(['municipality_id']);
            $table->dropForeign(['city_id']);
            $table->dropForeign(['sub_municipality_id']);
            $table->dropForeign(['barangay_id']);
            $table->dropColumn([
                'region_id',
                'province_id',
                'special_area_id',
                'municipality_id',
                'city_id',
                'sub_municipality_id',
                'barangay_id',
            ]);
        });
    }
};
