<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_pekerjaan', function (Blueprint $table) {
            $table->string('kd_pekerjaan')->primary();
            $table->string('kode', 30);
            $table->string('nama', 150);
            $table->text('keterangan')->nullable();
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();
        });

        DB::statement('CREATE UNIQUE INDEX master_pekerjaan_kode_unique ON master_pekerjaan (LOWER(kode))');
        DB::statement('CREATE UNIQUE INDEX master_pekerjaan_nama_unique ON master_pekerjaan (LOWER(nama))');
        DB::statement("ALTER TABLE master_pekerjaan ADD CONSTRAINT master_pekerjaan_kode_format
            CHECK (kode ~ '^[A-Z0-9_]+$')");
    }

    public function down(): void
    {
        Schema::dropIfExists('master_pekerjaan');
    }
};
