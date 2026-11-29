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
        Schema::create('master_jenis_riwayat_departemen', function (Blueprint $table) {
            $table->string('kd_jenis_riwayat')->primary();
            $table->string('kode', 40);
            $table->string('nama', 100);
            $table->text('keterangan')->nullable();
            $table->enum('otomatis', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();
        });

        DB::statement('CREATE UNIQUE INDEX master_jenis_riwayat_departemen_kode_unique ON master_jenis_riwayat_departemen (LOWER(kode))');
        DB::statement("ALTER TABLE master_jenis_riwayat_departemen ADD CONSTRAINT master_jenis_riwayat_departemen_kode_format
            CHECK (kode ~ '^[A-Z0-9_]+$')");

        DB::statement("ALTER TABLE master_jenis_riwayat_departemen ADD CONSTRAINT master_jenis_riwayat_departemen_otomatis_aktif
            CHECK (otomatis = 'TIDAK' OR status = 'AKTIF')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_jenis_riwayat_departemen');
    }
};
