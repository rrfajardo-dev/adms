<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Applicant accounts. Deliberately separate from `users`, which is reserved for HR personnel.
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();

            // Same values as users.theme_preference: 'light' or 'dark'.
            $table->string('theme_preference', 20)->default('light');

            // Two-factor authentication. The secret is stored encrypted (model cast); recovery codes
            // are stored only as keyed hashes, so neither can be read back from the database.
            $table->text('google2fa_secret')->nullable();
            $table->boolean('google2fa_enabled')->default(false);
            $table->timestamp('google2fa_confirmed_at')->nullable();
            $table->unsignedBigInteger('google2fa_last_timestamp')->nullable();
            $table->json('recovery_codes')->nullable();

            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        // Applicant password resets use their own broker/table so they never mix with HR resets.
        Schema::create('applicant_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_password_reset_tokens');
        Schema::dropIfExists('applicants');
    }
};
