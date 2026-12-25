<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Personal information (one row per applicant). Columns are nullable because the account is
        // created before the profile is filled in; the "mandatory" fields are enforced by validation
        // and by ApplicantProfile::isComplete() before an application can be submitted.
        Schema::create('applicant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('fname')->nullable();
            $table->string('mname')->nullable();
            $table->string('lname')->nullable();
            $table->string('qual', 50)->nullable();
            $table->date('bdate')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('muni', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('educ')->nullable();
            $table->string('eligibility')->nullable();
            $table->timestamps();

            $table->index(['lname', 'fname']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_profiles');
    }
};
