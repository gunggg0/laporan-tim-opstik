<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('log_aktivitas') && ! Schema::hasColumn('log_aktivitas', 'is_private')) {
            Schema::table('log_aktivitas', function (Blueprint $table) {
                $table->boolean('is_private')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('log_aktivitas') && Schema::hasColumn('log_aktivitas', 'is_private')) {
            Schema::table('log_aktivitas', function (Blueprint $table) {
                $table->dropIndex(['is_private']);
                $table->dropColumn('is_private');
            });
        }
    }
};
