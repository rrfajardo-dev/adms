<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('privacy_notices', function (Blueprint $table) {
            $table->id();
            $table->string('version', 20)->unique();
            $table->string('title');
            $table->longText('content');
            $table->char('content_hash', 64);
            $table->boolean('is_active')->default(false);
            $table->timestamp('effective_at')->nullable();
            $table->timestamps();
        });

        // Persistent proof that an applicant accepted a specific version of the notice.
        Schema::create('applicant_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('privacy_notice_id')->constrained()->restrictOnDelete();
            $table->string('notice_version', 20);
            $table->char('notice_hash', 64);
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->unique(['applicant_id', 'privacy_notice_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_consents');
        Schema::dropIfExists('privacy_notices');
    }
};
