<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_alasan_keluar', function (Blueprint $table) {
            $table->string('kd_alasan_keluar')->primary();
            $table->string('kode', 40);
            $table->string('nama', 100);
            $table->text('keterangan')->nullable();
            $table->enum('bisa_dipekerjakan_lagi', ['YA', 'TIDAK'])->default('YA');
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();
        });

        DB::statement('CREATE UNIQUE INDEX master_alasan_keluar_kode_unique ON master_alasan_keluar (LOWER(kode))');
        DB::statement("ALTER TABLE master_alasan_keluar ADD CONSTRAINT master_alasan_keluar_kode_format
            CHECK (kode ~ '^[A-Z0-9_]+$')");
    }

    public function down(): void
    {
        Schema::dropIfExists('master_alasan_keluar');
    }
};
