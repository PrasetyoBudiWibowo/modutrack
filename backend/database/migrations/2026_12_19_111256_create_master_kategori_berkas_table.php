<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_kategori_berkas', function (Blueprint $table) {
            $table->string('kd_kategori_berkas')->primary();
            $table->string('kode', 40);
            $table->string('nama', 100);
            $table->text('keterangan')->nullable();
            $table->enum('sensitivitas', ['BIASA', 'SENSITIF', 'SANGAT_SENSITIF'])->default('SENSITIF');
            $table->enum('punya_kedaluwarsa', ['YA', 'TIDAK'])->default('TIDAK');
            $table->unsignedSmallInteger('lama_simpan_bulan')->nullable();
            $table->enum('bawaan_sistem', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();
        });

        DB::statement('CREATE UNIQUE INDEX master_kategori_berkas_kode_unique ON master_kategori_berkas (LOWER(kode))');
        DB::statement("ALTER TABLE master_kategori_berkas ADD CONSTRAINT master_kategori_berkas_kode_format
            CHECK (kode ~ '^[A-Z0-9_]+$')");

        DB::statement("ALTER TABLE master_kategori_berkas ADD CONSTRAINT master_kategori_berkas_lama_simpan_wajar
            CHECK (lama_simpan_bulan IS NULL OR lama_simpan_bulan > 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('master_kategori_berkas');
    }
};
