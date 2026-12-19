<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_pengaturan_hrd', function (Blueprint $table) {
            $table->string('kd_riwayat_pengaturan')->primary();
            $table->string('kunci', 100);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->text('alasan')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kunci')->references('kunci')->on('pengaturan_hrd')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kunci', 'tgl_input']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pengaturan_hrd');
    }
};
