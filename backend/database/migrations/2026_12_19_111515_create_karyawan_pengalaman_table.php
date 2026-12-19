<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_pengalaman', function (Blueprint $table) {
            $table->string('kd_pengalaman')->primary();
            $table->string('kd_karyawan');
            $table->string('nama_perusahaan', 200);
            $table->string('jabatan', 150)->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->text('alasan_keluar')->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index('kd_karyawan');
        });

        DB::statement('ALTER TABLE karyawan_pengalaman ADD CONSTRAINT karyawan_pengalaman_tanggal_wajar
            CHECK (tgl_mulai IS NULL OR tgl_selesai IS NULL OR tgl_selesai >= tgl_mulai)');
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_pengalaman');
    }
};
