<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_akses_data', function (Blueprint $table) {
            $table->string('kd_log_akses')->primary();
            $table->string('kd_user');
            $table->string('kd_karyawan')->nullable();       // pemilik data yang diakses
            $table->string('jenis_data', 30);                // BERKAS, ARSIP, IDENTITAS, REKENING, dst.
            $table->enum('aksi', ['LIHAT', 'UNDUH', 'UNGGAH', 'HAPUS', 'EKSPOR', 'PULIHKAN', 'MUSNAHKAN']);
            $table->string('kd_rujukan')->nullable();        // mis. kd_dokumen
            $table->text('keterangan')->nullable();

            $table->date('tgl_akses');
            $table->time('waktu_akses');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_karyawan', 'tgl_akses']);
            $table->index(['kd_user', 'tgl_akses']);
            $table->index(['jenis_data', 'aksi']);
        });

        DB::statement("ALTER TABLE log_akses_data ADD CONSTRAINT log_akses_data_jenis_data_format
            CHECK (jenis_data ~ '^[A-Z0-9_]+$')");
    }

    public function down(): void
    {
        Schema::dropIfExists('log_akses_data');
    }
};
