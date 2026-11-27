<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_divisi', function (Blueprint $table) {
            $table->string('kd_divisi')->primary();
            $table->string('kd_perusahaan');
            $table->string('kd_induk')->nullable();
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

            $table->foreign('kd_perusahaan')->references('kd_perusahaan')->on('master_perusahaan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index('kd_perusahaan');
            $table->index('kd_induk');
            $table->index('status');


            $table->unique(['kd_divisi', 'kd_perusahaan']);
        });

        Schema::table('master_divisi', function (Blueprint $table) {
            $table->foreign(['kd_induk', 'kd_perusahaan'])
                ->references(['kd_divisi', 'kd_perusahaan'])->on('master_divisi')
                ->onUpdate('cascade')->onDelete('restrict');
        });

        DB::statement('CREATE UNIQUE INDEX master_divisi_kode_unique ON master_divisi (kd_perusahaan, LOWER(kode))');

        DB::statement("ALTER TABLE master_divisi ADD CONSTRAINT master_divisi_kode_format
            CHECK (kode ~ '^[A-Za-z0-9-]+$')");

        DB::statement('ALTER TABLE master_divisi ADD CONSTRAINT master_divisi_bukan_induk_sendiri
            CHECK (kd_induk IS NULL OR kd_induk <> kd_divisi)');
    }

    public function down(): void
    {
        Schema::dropIfExists('master_divisi');
    }
};
