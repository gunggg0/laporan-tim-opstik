<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create `log_aktivitas` on fresh installs or non-destructively upgrade legacy `log_aktivitas`.
     */
    public function up(): void
    {
        if (! Schema::hasTable('log_aktivitas')) {
            Schema::create('log_aktivitas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('username', 100);
                $table->text('aktivitas');
                $table->unsignedBigInteger('laporan_id')->nullable()->index();
                $table->timestamp('created_at')->useCurrent()->index();
            });

            return;
        }

        $addedCreatedAt = false;
        Schema::table('log_aktivitas', function (Blueprint $table) use (&$addedCreatedAt) {
            if (! Schema::hasColumn('log_aktivitas', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            }
            if (! Schema::hasColumn('log_aktivitas', 'laporan_id')) {
                $table->unsignedBigInteger('laporan_id')->nullable()->index();
            }
            if (! Schema::hasColumn('log_aktivitas', 'created_at')) {
                $table->timestamp('created_at')->nullable()->index();
                $addedCreatedAt = true;
            }
        });

        if ($addedCreatedAt && Schema::hasColumn('log_aktivitas', 'tanggal')) {
            DB::statement('UPDATE log_aktivitas SET created_at = tanggal WHERE created_at IS NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
