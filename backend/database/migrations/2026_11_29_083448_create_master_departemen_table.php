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
        Schema::create('master_departemen', function (Blueprint $table) {
            $table->string('kd_departemen')->primary();
            $table->string('kd_perusahaan');
            $table->string('kd_divisi')->nullable();
            $table->string('kd_induk')->nullable();
            $table->string('kode', 30);
            $table->string('nama_departemen', 150);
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
            $table->foreign('kd_divisi')->references('kd_divisi')->on('master_divisi')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_perusahaan', 'kd_divisi']);
            $table->index('kd_induk');
        });

        Schema::table('master_departemen', function (Blueprint $table) {
            $table->foreign('kd_induk')->references('kd_departemen')->on('master_departemen')
                ->onUpdate('cascade')->onDelete('restrict');
        });

        DB::statement('CREATE UNIQUE INDEX master_departemen_kode_unique ON master_departemen (kd_perusahaan, LOWER(kode))');

        DB::statement('ALTER TABLE master_departemen ADD CONSTRAINT master_departemen_bukan_induk_sendiri
            CHECK (kd_induk IS NULL OR kd_induk <> kd_departemen)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_departemen');
    }
};
