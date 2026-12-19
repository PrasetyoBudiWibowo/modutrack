<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_dokumen', function (Blueprint $table) {
            $table->string('kd_dokumen')->primary();
            $table->string('kd_karyawan');
            $table->string('kd_kategori_berkas');
            $table->string('judul', 200);
            $table->string('nomor_dokumen', 100)->nullable();
            $table->string('nama_file_asli', 255);
            $table->string('path_penyimpanan', 500);
            $table->string('mime', 100);
            $table->unsignedBigInteger('ukuran_byte');
            $table->string('checksum', 64);
            $table->date('tgl_terbit')->nullable();
            $table->date('tgl_kedaluwarsa')->nullable();

            // Terkait satu kontrak atau satu penempatan (maksimal salah satu)
            $table->string('kd_kontrak')->nullable();
            $table->string('kd_penempatan')->nullable();

            // Versi dokumen
            $table->string('kd_dokumen_sebelumnya')->nullable();
            $table->unsignedSmallInteger('versi')->default(1);
            $table->enum('status', ['AKTIF', 'DIGANTI', 'DIHAPUS'])->default('AKTIF');

            // Letak file fisik; barisnya sendiri tidak pernah dipindah atau dihapus
            $table->enum('lokasi_file', ['AKTIF', 'ARSIP', 'DIMUSNAHKAN'])->default('AKTIF');
            $table->date('jatuh_tempo_retensi')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_kategori_berkas')->references('kd_kategori_berkas')->on('master_kategori_berkas')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_kontrak')->references('kd_kontrak')->on('karyawan_kontrak')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_penempatan')->references('kd_penempatan')->on('karyawan_penempatan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_karyawan', 'kd_kategori_berkas']);
            $table->index('kd_kontrak');
            $table->index('kd_penempatan');
            $table->index('lokasi_file');
            $table->index('jatuh_tempo_retensi');
            $table->unique('path_penyimpanan');
        });

        Schema::table('karyawan_dokumen', function (Blueprint $table) {
            $table->foreign('kd_dokumen_sebelumnya')->references('kd_dokumen')->on('karyawan_dokumen')
                ->onUpdate('cascade')->onDelete('restrict');
        });

        DB::statement('ALTER TABLE karyawan_dokumen ADD CONSTRAINT karyawan_dokumen_satu_induk
            CHECK (kd_kontrak IS NULL OR kd_penempatan IS NULL)');

        DB::statement('ALTER TABLE karyawan_dokumen ADD CONSTRAINT karyawan_dokumen_versi_sebelumnya_valid
            CHECK (kd_dokumen_sebelumnya IS NULL OR kd_dokumen_sebelumnya <> kd_dokumen)');

        DB::statement('ALTER TABLE karyawan_dokumen ADD CONSTRAINT karyawan_dokumen_tanggal_wajar
            CHECK (tgl_terbit IS NULL OR tgl_kedaluwarsa IS NULL OR tgl_kedaluwarsa >= tgl_terbit)');
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_dokumen');
    }
};
