<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_alamat', function (Blueprint $table) {
            $table->string('kd_alamat')->primary();
            $table->string('kd_karyawan');
            $table->enum('jenis', ['KTP', 'DOMISILI', 'LAINNYA']);
            $table->text('alamat')->nullable();
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->string('kd_provinsi')->nullable();
            $table->string('kd_kabupaten_kota')->nullable();
            $table->string('kd_kecamatan')->nullable();
            $table->enum('mode_desa', ['PILIH', 'MANUAL'])->nullable();
            $table->string('kd_village')->nullable();            // mode PILIH
            $table->string('nama_desa_manual', 150)->nullable(); // mode MANUAL
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_provinsi')->references('kd_provinsi')->on('tbl_master_provinsi')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_kabupaten_kota')->references('kd_kabupaten_kota')->on('tbl_master_kabupaten_kota')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_kecamatan')->references('kd_kecamatan')->on('tbl_master_kecamatan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_village')->references('kd_village')->on('tbl_master_village')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_karyawan', 'jenis']);
        });

        // Satu alamat aktif per jenis untuk setiap karyawan
        DB::statement("CREATE UNIQUE INDEX karyawan_alamat_satu_aktif_per_jenis ON karyawan_alamat (kd_karyawan, jenis) WHERE status = 'AKTIF'");

        DB::statement("ALTER TABLE karyawan_alamat ADD CONSTRAINT karyawan_alamat_wilayah_konsisten CHECK (
            (kd_provinsi IS NULL AND kd_kabupaten_kota IS NULL AND kd_kecamatan IS NULL
                AND mode_desa IS NULL AND kd_village IS NULL AND nama_desa_manual IS NULL)
            OR (kd_provinsi IS NOT NULL AND kd_kabupaten_kota IS NOT NULL AND kd_kecamatan IS NOT NULL
                AND (
                    (mode_desa = 'PILIH' AND kd_village IS NOT NULL AND nama_desa_manual IS NULL)
                    OR (mode_desa = 'MANUAL' AND kd_village IS NULL AND nama_desa_manual IS NOT NULL)
                ))
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_alamat');
    }
};
