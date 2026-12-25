<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('applications')
            ->select('applicant_id')
            ->groupBy('applicant_id')
            ->havingRaw('count(*) > 1')
            ->exists();

        if ($duplicates) {
            throw new RuntimeException('Cannot limit applicants to one application while an applicant still has more than one application.');
        }

        Schema::table('applications', function (Blueprint $table) {
            $table->unique('applicant_id');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropUnique(['applicant_id']);
        });
    }
};
