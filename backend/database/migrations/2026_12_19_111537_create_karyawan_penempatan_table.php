<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_penempatan', function (Blueprint $table) {
            $table->string('kd_penempatan')->primary();
            $table->string('kd_karyawan');
            $table->string('kd_jenis_penempatan');
            $table->string('kd_perusahaan');
            $table->string('kd_divisi')->nullable();
            $table->string('kd_departemen')->nullable();
            $table->string('kd_jabatan');
            $table->enum('sifat', ['UTAMA', 'TAMBAHAN'])->default('UTAMA');
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tgl_sk')->nullable();
            $table->date('tgl_mulai');
            $table->date('tgl_selesai')->nullable();      // kosong = masih berjalan
            $table->text('alasan')->nullable();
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
            $table->foreign('kd_jenis_penempatan')->references('kd_jenis_penempatan')->on('master_jenis_penempatan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_perusahaan')->references('kd_perusahaan')->on('master_perusahaan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_divisi')->references('kd_divisi')->on('master_divisi')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_departemen')->references('kd_departemen')->on('master_departemen')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_jabatan')->references('kd_jabatan')->on('master_jabatan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_karyawan', 'tgl_mulai']);
            $table->index('kd_perusahaan');
            $table->index('kd_divisi');
            $table->index('kd_departemen');
            $table->index('kd_jabatan');
        });

        DB::statement('ALTER TABLE karyawan_penempatan ADD CONSTRAINT karyawan_penempatan_tanggal_wajar
            CHECK (tgl_selesai IS NULL OR tgl_selesai >= tgl_mulai)');

        DB::statement("ALTER TABLE karyawan_penempatan ADD CONSTRAINT karyawan_penempatan_alasan_batal_wajib
            CHECK (dibatalkan = 'TIDAK' OR alasan_batal IS NOT NULL)");

        // Penempatan utama tidak boleh bertabrakan. Penempatan tambahan (rangkap) dikecualikan.
        DB::statement("ALTER TABLE karyawan_penempatan ADD CONSTRAINT karyawan_penempatan_utama_tidak_tumpang_tindih
            EXCLUDE USING gist (
                kd_karyawan WITH =,
                daterange(tgl_mulai, tgl_selesai, '[]') WITH &&
            ) WHERE (sifat = 'UTAMA' AND dibatalkan = 'TIDAK')");
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_penempatan');
    }
};
