<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('required_by_default')->default(false);
            $table->boolean('allows_multiple')->default(false);
            $table->unsignedTinyInteger('max_files')->default(1);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Publication lifecycle of a position (draft -> published -> closed/archived).
        // This is NOT an application status; applications have no status at all.
        Schema::create('job_positions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('item_number', 50)->nullable()->unique();
            $table->text('description');
            $table->text('qualifications');
            $table->string('state', 20)->default('draft');
            $table->date('closing_date')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['state', 'closing_date']);
        });

        // Which documents a position asks for, and whether each one is mandatory.
        Schema::create('document_type_job_position', function (Blueprint $table) {
            $table->foreignId('job_position_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();
            $table->boolean('is_required')->default(true);

            $table->primary(['job_position_id', 'document_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_type_job_position');
        Schema::dropIfExists('job_positions');
        Schema::dropIfExists('document_types');
    }
};
