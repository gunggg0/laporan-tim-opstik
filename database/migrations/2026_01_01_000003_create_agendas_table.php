<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create `agenda` on fresh installs or non-destructively upgrade legacy `agenda`.
     */
    public function up(): void
    {
        if (! Schema::hasTable('agenda')) {
            Schema::create('agenda', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('title', 255);
                $table->date('tanggal_mulai')->index();
                $table->date('tanggal_selesai')->nullable();
                $table->string('lokasi', 255)->nullable();
                $table->text('lokasi_detail')->nullable();
                $table->string('jenis_rhk', 50)->nullable();
                $table->string('pic', 255)->nullable();
                $table->text('tim')->nullable();
                $table->text('uraian')->nullable();
                $table->string('perkiraan_waktu', 50)->nullable();
                $table->text('evidence')->nullable();
                $table->text('bukti_permintaan')->nullable();
                $table->timestamps();
            });

            return;
        }

        Schema::table('agenda', function (Blueprint $table) {
            if (! Schema::hasColumn('agenda', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            }
            if (! Schema::hasColumn('agenda', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (! Schema::hasColumn('agenda', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agenda');
    }
};
