<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_positions', function (Blueprint $table) {
            $table->foreignId('station_id')->nullable()->after('item_number');
            $table->foreignId('office_id')->nullable()->after('station_id');
            $table->string('salary_grade', 50)->nullable()->after('office_id');
            $table->decimal('salary', 12, 2)->nullable()->after('salary_grade');
            $table->text('training')->nullable()->after('salary');
            $table->text('experience')->nullable()->after('training');
            $table->text('eligibility')->nullable()->after('experience');
            $table->text('competency')->nullable()->after('eligibility');
        });

        $this->backfillExistingPositions();

        Schema::table('job_positions', function (Blueprint $table) {
            $table->unsignedBigInteger('station_id')->nullable(false)->change();
            $table->unsignedBigInteger('office_id')->nullable(false)->change();
            $table->string('salary_grade', 50)->nullable(false)->change();

            $table->foreign('station_id')->references('id')->on('stations')->restrictOnDelete();
            $table->foreign('office_id')->references('id')->on('offices')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('job_positions', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropForeign(['office_id']);
            $table->dropColumn([
                'station_id', 'office_id', 'salary_grade', 'salary',
                'training', 'experience', 'eligibility', 'competency',
            ]);
        });
    }

    /**
     * Existing positions pre-date station, office and salary grade. Assign a preserved
     * placeholder so the new required columns can be enforced without dropping records.
     */
    private function backfillExistingPositions(): void
    {
        if (! DB::table('job_positions')->exists()) {
            return;
        }

        $stationId = DB::table('stations')->orderBy('id')->value('id');
        if (! $stationId) {
            $stationId = DB::table('stations')->insertGetId([
                'name'       => 'Unassigned',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $officeId = DB::table('offices')->whereNull('deleted_at')->orderBy('id')->value('id')
            ?? DB::table('offices')->orderBy('id')->value('id');

        if (! $officeId) {
            $officeId = DB::table('offices')->insertGetId([
                'name'       => 'Unassigned',
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('job_positions')->whereNull('station_id')->update(['station_id' => $stationId]);
        DB::table('job_positions')->whereNull('office_id')->update(['office_id' => $officeId]);
        DB::table('job_positions')
            ->where(fn ($query) => $query->whereNull('salary_grade')->orWhere('salary_grade', ''))
            ->update(['salary_grade' => 'Unspecified']);
    }
};
