<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_karyawan', function (Blueprint $table) {
            // Data umum
            $table->string('kd_karyawan')->primary();
            $table->string('nomor_induk', 40);
            $table->string('nama_lengkap', 150);
            $table->string('nama_panggilan', 60)->nullable();
            $table->string('gelar_depan', 40)->nullable();
            $table->string('gelar_belakang', 40)->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->string('foto_path', 500)->nullable();
            $table->date('tgl_masuk_pertama')->nullable();
            $table->string('kd_user', 50)->nullable();
            $table->text('keterangan')->nullable();

            // Salinan kontrak terbaru (dijaga service dalam transaksi yang sama dengan kontrak)
            $table->string('kd_jenis_kontrak')->nullable();
            $table->date('tgl_mulai_kontrak')->nullable();
            $table->date('tgl_akhir_kontrak')->nullable();
            $table->string('kd_kontrak_terbaru')->nullable();

            // Salinan data yang berlaku hari ini (disinkronkan tugas harian dan saat simpan)
            $table->string('kd_perusahaan')->nullable();
            $table->string('kd_divisi')->nullable();
            $table->string('kd_departemen')->nullable();
            $table->string('kd_jabatan')->nullable();
            $table->string('kd_penempatan_berlaku')->nullable();
            $table->string('kd_atasan')->nullable();
            $table->string('status_kerja', 20)->nullable();
            $table->string('kd_status_kerja_berlaku')->nullable();
            $table->timestamp('tgl_sinkron_terakhir')->nullable();

            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_jenis_kontrak')->references('kd_jenis_kontrak')->on('master_jenis_kontrak')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_perusahaan')->references('kd_perusahaan')->on('master_perusahaan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_divisi')->references('kd_divisi')->on('master_divisi')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_departemen')->references('kd_departemen')->on('master_departemen')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_jabatan')->references('kd_jabatan')->on('master_jabatan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index('kd_perusahaan');
            $table->index('kd_divisi');
            $table->index('kd_departemen');
            $table->index('kd_jabatan');
            $table->index('kd_atasan');
            $table->index('status_kerja');
            $table->index('status');
        });

        // kd_atasan merujuk ke karyawan lain (self reference)
        Schema::table('master_karyawan', function (Blueprint $table) {
            $table->foreign('kd_atasan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
        });

        DB::statement('CREATE UNIQUE INDEX master_karyawan_nomor_induk_unique ON master_karyawan (LOWER(nomor_induk))');

        // Satu akun login hanya boleh dimiliki satu karyawan
        DB::statement('CREATE UNIQUE INDEX master_karyawan_kd_user_unique ON master_karyawan (kd_user) WHERE kd_user IS NOT NULL');

        DB::statement("ALTER TABLE master_karyawan ADD CONSTRAINT master_karyawan_nomor_induk_format
            CHECK (nomor_induk ~ '^[A-Za-z0-9._/-]+$')");

        DB::statement('ALTER TABLE master_karyawan ADD CONSTRAINT master_karyawan_bukan_atasan_sendiri
            CHECK (kd_atasan IS NULL OR kd_atasan <> kd_karyawan)');

        DB::statement("ALTER TABLE master_karyawan ADD CONSTRAINT master_karyawan_status_kerja_valid
            CHECK (status_kerja IS NULL OR status_kerja IN ('AKTIF', 'CUTI_PANJANG', 'SKORSING', 'KELUAR'))");

        DB::statement('ALTER TABLE master_karyawan ADD CONSTRAINT master_karyawan_tanggal_kontrak_wajar
            CHECK (tgl_akhir_kontrak IS NULL OR (tgl_mulai_kontrak IS NOT NULL AND tgl_akhir_kontrak >= tgl_mulai_kontrak))');
    }

    public function down(): void
    {
        Schema::dropIfExists('master_karyawan');
    }
};
