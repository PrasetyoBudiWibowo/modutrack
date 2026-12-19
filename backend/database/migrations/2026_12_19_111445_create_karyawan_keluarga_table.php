<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_keluarga', function (Blueprint $table) {
            $table->string('kd_keluarga')->primary();
            $table->string('kd_karyawan');
            $table->string('kd_hubungan');
            $table->string('nama', 150);
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->string('pekerjaan', 100)->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->enum('tanggungan', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('kontak_darurat', ['YA', 'TIDAK'])->default('TIDAK');
            $table->string('kd_karyawan_terkait')->nullable(); // anggota keluarga yang juga karyawan
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_hubungan')->references('kd_hubungan')->on('master_hubungan_keluarga')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_karyawan_terkait')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index('kd_karyawan');
            $table->index('kd_karyawan_terkait');
        });

        DB::statement('ALTER TABLE karyawan_keluarga ADD CONSTRAINT karyawan_keluarga_bukan_diri_sendiri
            CHECK (kd_karyawan_terkait IS NULL OR kd_karyawan_terkait <> kd_karyawan)');
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_keluarga');
    }
};
