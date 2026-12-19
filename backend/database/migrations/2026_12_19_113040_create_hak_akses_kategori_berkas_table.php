<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hak_akses_kategori_berkas', function (Blueprint $table) {
            $table->string('kd_hak_akses_berkas')->primary();
            $table->string('kd_user');
            $table->string('kd_kategori_berkas');
            $table->enum('bisa_lihat', ['YA', 'TIDAK'])->default('YA');
            $table->enum('bisa_unduh', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('bisa_unggah', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('bisa_hapus', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('bisa_lihat_arsip', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('bisa_pulihkan_arsip', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('bisa_musnahkan_arsip', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('cakupan', ['DIRI_SENDIRI', 'BAWAHAN_LANGSUNG', 'PERUSAHAAN', 'SEMUA'])->default('DIRI_SENDIRI');
            $table->date('berlaku_sampai')->nullable();
            $table->enum('status_akses', ['YA', 'TIDAK'])->default('YA');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('kd_kategori_berkas')->references('kd_kategori_berkas')->on('master_kategori_berkas')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->unique(['kd_user', 'kd_kategori_berkas']);
            $table->index('kd_kategori_berkas');
        });

        DB::statement("ALTER TABLE hak_akses_kategori_berkas ADD CONSTRAINT hak_akses_kategori_berkas_unduh_butuh_lihat
            CHECK (bisa_unduh = 'TIDAK' OR bisa_lihat = 'YA')");

        DB::statement("ALTER TABLE hak_akses_kategori_berkas ADD CONSTRAINT hak_akses_kategori_berkas_arsip_butuh_lihat
            CHECK ((bisa_pulihkan_arsip = 'TIDAK' AND bisa_musnahkan_arsip = 'TIDAK') OR bisa_lihat_arsip = 'YA')");
    }

    public function down(): void
    {
        Schema::dropIfExists('hak_akses_kategori_berkas');
    }
};
