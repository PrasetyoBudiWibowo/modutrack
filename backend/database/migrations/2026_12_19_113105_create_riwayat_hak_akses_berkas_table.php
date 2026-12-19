<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_hak_akses_berkas', function (Blueprint $table) {
            $table->string('kd_riwayat_hak_akses')->primary();
            $table->string('kd_hak_akses_berkas')->nullable();
            $table->string('kd_user');
            $table->string('kd_kategori_berkas');
            $table->enum('aksi', ['BERI', 'UBAH', 'CABUT']);
            $table->jsonb('nilai_lama')->nullable();
            $table->jsonb('nilai_baru')->nullable();
            $table->text('alasan')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_kategori_berkas')->references('kd_kategori_berkas')->on('master_kategori_berkas')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_user', 'kd_kategori_berkas']);
            $table->index('tgl_input');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_hak_akses_berkas');
    }
};
