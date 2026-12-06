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
        Schema::create('master_jabatan', function (Blueprint $table) {
            $table->string('kd_jabatan')->primary();
            $table->string('kd_perusahaan');
            $table->string('kd_level_jabatan');
            $table->string('kd_induk')->nullable(); // atasan langsung
            $table->string('kode', 30);
            $table->string('nama_jabatan', 150);
            $table->text('keterangan')->nullable();
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_perusahaan')->references('kd_perusahaan')->on('master_perusahaan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_level_jabatan')->references('kd_level_jabatan')->on('master_level_jabatan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_perusahaan', 'kd_induk']);
            $table->index('kd_level_jabatan');
        });

        Schema::table('master_jabatan', function (Blueprint $table) {
            $table->foreign('kd_induk')->references('kd_jabatan')->on('master_jabatan')
                ->onUpdate('cascade')->onDelete('restrict');
        });


        DB::statement("CREATE UNIQUE INDEX master_jabatan_kode_aktif_unique ON master_jabatan (kd_perusahaan, LOWER(kode)) WHERE status = 'AKTIF'");
        DB::statement("CREATE UNIQUE INDEX master_jabatan_nama_aktif_unique ON master_jabatan (kd_perusahaan, LOWER(nama_jabatan)) WHERE status = 'AKTIF'");

        DB::statement("ALTER TABLE master_jabatan ADD CONSTRAINT master_jabatan_kode_format
            CHECK (kode ~ '^[A-Z0-9-]+$')");
        DB::statement('ALTER TABLE master_jabatan ADD CONSTRAINT master_jabatan_bukan_atasan_sendiri
            CHECK (kd_induk IS NULL OR kd_induk <> kd_jabatan)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_jabatan');
    }
};
