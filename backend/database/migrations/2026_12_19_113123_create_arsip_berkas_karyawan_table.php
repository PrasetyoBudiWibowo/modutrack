<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arsip_berkas_karyawan', function (Blueprint $table) {
            $table->string('kd_arsip')->primary();
            $table->string('kd_dokumen');
            $table->string('kd_karyawan');
            $table->date('tgl_arsip');
            $table->text('alasan_arsip')->nullable();
            $table->string('kd_status_kerja_pemicu')->nullable();
            $table->string('path_asal', 500);
            $table->string('path_arsip', 500);
            $table->string('checksum', 64);
            $table->enum('status', ['DIARSIPKAN', 'DIPULIHKAN', 'JATUH_TEMPO', 'DIMUSNAHKAN'])->default('DIARSIPKAN');

            $table->date('tgl_pulih')->nullable();
            $table->string('user_pulih')->nullable();
            $table->text('alasan_pulih')->nullable();

            $table->date('tgl_musnah')->nullable();
            $table->string('user_musnah')->nullable();
            $table->text('alasan_musnah')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_dokumen')->references('kd_dokumen')->on('karyawan_dokumen')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_status_kerja_pemicu')->references('kd_status_kerja')->on('karyawan_status_kerja')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index('kd_dokumen');
            $table->index(['kd_karyawan', 'status']);
            $table->index('status');
            $table->unique('path_arsip');
        });

        // Satu dokumen hanya boleh punya satu catatan arsip yang masih berlaku
        DB::statement("CREATE UNIQUE INDEX arsip_berkas_karyawan_satu_berlaku
            ON arsip_berkas_karyawan (kd_dokumen) WHERE status IN ('DIARSIPKAN', 'JATUH_TEMPO')");

        DB::statement("ALTER TABLE arsip_berkas_karyawan ADD CONSTRAINT arsip_berkas_karyawan_pulih_lengkap
            CHECK (status <> 'DIPULIHKAN' OR (tgl_pulih IS NOT NULL AND user_pulih IS NOT NULL))");

        DB::statement("ALTER TABLE arsip_berkas_karyawan ADD CONSTRAINT arsip_berkas_karyawan_musnah_lengkap
            CHECK (status <> 'DIMUSNAHKAN'
                OR (tgl_musnah IS NOT NULL AND user_musnah IS NOT NULL AND alasan_musnah IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('arsip_berkas_karyawan');
    }
};
