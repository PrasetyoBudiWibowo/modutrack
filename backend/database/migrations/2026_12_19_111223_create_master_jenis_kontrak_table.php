<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_jenis_kontrak', function (Blueprint $table) {
            $table->string('kd_jenis_kontrak')->primary();
            $table->string('kode', 30);
            $table->string('nama', 100);
            $table->text('keterangan')->nullable();
            $table->enum('wajib_tanggal', ['YA', 'TIDAK'])->default('YA');
            $table->enum('wajib_dokumen', ['YA', 'TIDAK'])->default('YA');
            $table->unsignedSmallInteger('maks_perpanjangan')->nullable();
            $table->unsignedSmallInteger('maks_total_bulan')->nullable();
            $table->enum('aksi_batas', ['BLOKIR', 'PERINGATAN'])->default('PERINGATAN');
            $table->unsignedSmallInteger('hari_peringatan')->nullable();
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();
        });

        DB::statement('CREATE UNIQUE INDEX master_jenis_kontrak_kode_unique ON master_jenis_kontrak (LOWER(kode))');
        DB::statement("ALTER TABLE master_jenis_kontrak ADD CONSTRAINT master_jenis_kontrak_kode_format
            CHECK (kode ~ '^[A-Z0-9_]+$')");

        DB::statement("ALTER TABLE master_jenis_kontrak ADD CONSTRAINT master_jenis_kontrak_batas_perpanjangan_wajar
            CHECK (maks_perpanjangan IS NULL OR maks_perpanjangan >= 0)");

        DB::statement("ALTER TABLE master_jenis_kontrak ADD CONSTRAINT master_jenis_kontrak_batas_total_bulan_wajar
            CHECK (maks_total_bulan IS NULL OR maks_total_bulan > 0)");

        DB::statement("ALTER TABLE master_jenis_kontrak ADD CONSTRAINT master_jenis_kontrak_hari_peringatan_wajar
            CHECK (hari_peringatan IS NULL OR hari_peringatan > 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('master_jenis_kontrak');
    }
};
