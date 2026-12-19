<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_status_kerja', function (Blueprint $table) {
            $table->string('kd_status_kerja')->primary();
            $table->string('kd_karyawan');
            $table->string('status_kerja', 20);
            $table->date('tgl_mulai');
            $table->date('tgl_selesai')->nullable();
            $table->string('kd_alasan_keluar')->nullable();
            $table->string('nomor_surat', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->enum('dibatalkan', ['YA', 'TIDAK'])->default('TIDAK');
            $table->text('alasan_batal')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_alasan_keluar')->references('kd_alasan_keluar')->on('master_alasan_keluar')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_karyawan', 'tgl_mulai']);
            $table->index('status_kerja');
        });

        DB::statement("ALTER TABLE karyawan_status_kerja ADD CONSTRAINT karyawan_status_kerja_valid
            CHECK (status_kerja IN ('AKTIF', 'CUTI_PANJANG', 'SKORSING', 'KELUAR'))");

        DB::statement("ALTER TABLE karyawan_status_kerja ADD CONSTRAINT karyawan_status_kerja_alasan_keluar_konsisten
            CHECK ((status_kerja = 'KELUAR') = (kd_alasan_keluar IS NOT NULL))");

        DB::statement('ALTER TABLE karyawan_status_kerja ADD CONSTRAINT karyawan_status_kerja_tanggal_wajar
            CHECK (tgl_selesai IS NULL OR tgl_selesai >= tgl_mulai)');

        DB::statement("ALTER TABLE karyawan_status_kerja ADD CONSTRAINT karyawan_status_kerja_alasan_batal_wajib
            CHECK (dibatalkan = 'TIDAK' OR alasan_batal IS NOT NULL)");

        DB::statement("ALTER TABLE karyawan_status_kerja ADD CONSTRAINT karyawan_status_kerja_tidak_tumpang_tindih
            EXCLUDE USING gist (
                kd_karyawan WITH =,
                daterange(tgl_mulai, tgl_selesai, '[]') WITH &&
            ) WHERE (dibatalkan = 'TIDAK')");
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_status_kerja');
    }
};
