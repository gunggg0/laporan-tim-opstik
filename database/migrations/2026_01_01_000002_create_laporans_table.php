<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create `laporan` on fresh installs or non-destructively upgrade legacy `laporan`.
     */
    public function up(): void
    {
        if (! Schema::hasTable('laporan')) {
            Schema::create('laporan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('visibility', 20)->default('team')->index();
                $table->string('nama_pekerjaan', 255);
                $table->date('tanggal_mulai')->index();
                $table->date('tanggal_selesai')->nullable();
                $table->string('lokasi', 50)->index();
                $table->string('lokasi_detail', 255)->nullable();
                $table->string('pic', 255)->nullable();
                $table->string('jenis_rhk', 50)->nullable()->index();
                $table->text('jenis_pekerjaan')->nullable();
                $table->text('uraian');
                $table->text('tim')->nullable();
                $table->mediumText('evidence')->nullable();
                $table->string('bukti_permintaan', 255)->nullable();
                $table->timestamps();

                $table->index(['visibility', 'user_id']);
            });

            return;
        }

        Schema::table('laporan', function (Blueprint $table) {
            if (! Schema::hasColumn('laporan', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            }
            if (! Schema::hasColumn('laporan', 'visibility')) {
                $table->string('visibility', 20)->default('team')->index();
            }
            if (! Schema::hasColumn('laporan', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (! Schema::hasColumn('laporan', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};
