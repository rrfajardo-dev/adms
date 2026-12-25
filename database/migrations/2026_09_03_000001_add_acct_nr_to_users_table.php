<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'acct_nr')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('acct_nr')->nullable()->after('id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'acct_nr')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('acct_nr');
            });
        }
    }
};
