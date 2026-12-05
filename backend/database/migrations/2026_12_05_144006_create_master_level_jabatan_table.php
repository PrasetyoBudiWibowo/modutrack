<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('master_level_jabatan', function (Blueprint $table) {
            $table->string('kd_level_jabatan')->primary();
            $table->string('kode', 30);
            $table->string('nama', 100);
            $table->unsignedSmallInteger('urutan'); // 1 = level tertinggi
            $table->text('keterangan')->nullable();
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->index('urutan');
        });

        DB::statement('CREATE UNIQUE INDEX master_level_jabatan_kode_unique ON master_level_jabatan (LOWER(kode))');
        DB::statement('CREATE UNIQUE INDEX master_level_jabatan_nama_unique ON master_level_jabatan (LOWER(nama))');

        DB::statement("ALTER TABLE master_level_jabatan ADD CONSTRAINT master_level_jabatan_kode_format
            CHECK (kode ~ '^[A-Z0-9-]+$')");
        DB::statement('ALTER TABLE master_level_jabatan ADD CONSTRAINT master_level_jabatan_urutan_rentang
            CHECK (urutan BETWEEN 1 AND 99)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_level_jabatan');
    }
};
