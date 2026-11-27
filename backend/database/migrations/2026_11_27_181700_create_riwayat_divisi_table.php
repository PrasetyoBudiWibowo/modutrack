<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_divisi', function (Blueprint $table) {
            $table->string('kd_riwayat_divisi')->primary();
            $table->string('kd_divisi');
            $table->string('kd_jenis_riwayat');
            $table->jsonb('nama_lama')->nullable();
            $table->jsonb('nama_baru')->nullable();
            $table->date('tgl_berlaku');
            $table->text('alasan')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_divisi')->references('kd_divisi')->on('master_divisi')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_jenis_riwayat')->references('kd_jenis_riwayat')->on('master_jenis_riwayat_divisi')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_divisi', 'tgl_berlaku']);
            $table->index('kd_jenis_riwayat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_divisi');
    }
};
