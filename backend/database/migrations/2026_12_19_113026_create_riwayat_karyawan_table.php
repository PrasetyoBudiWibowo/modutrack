<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_karyawan', function (Blueprint $table) {
            $table->string('kd_riwayat_karyawan')->primary();
            $table->string('kd_karyawan');
            $table->string('kd_jenis_riwayat');
            $table->string('bagian', 30);
            $table->string('kd_rujukan')->nullable();
            $table->jsonb('nilai_lama')->nullable();
            $table->jsonb('nilai_baru')->nullable();
            $table->date('tgl_berlaku');
            $table->text('alasan')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_jenis_riwayat')->references('kd_jenis_riwayat')->on('master_jenis_riwayat_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_karyawan', 'tgl_berlaku']);
            $table->index(['bagian', 'kd_rujukan']);
            $table->index('kd_jenis_riwayat');
        });

        DB::statement("ALTER TABLE riwayat_karyawan ADD CONSTRAINT riwayat_karyawan_bagian_valid
            CHECK (bagian IN ('KARYAWAN', 'PROFIL', 'IDENTITAS', 'ALAMAT', 'KELUARGA', 'REKENING',
                'PENDIDIKAN', 'PENGALAMAN', 'DOKUMEN', 'KONTRAK', 'PENEMPATAN', 'ATASAN', 'STATUS_KERJA', 'AKUN'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_karyawan');
    }
};
