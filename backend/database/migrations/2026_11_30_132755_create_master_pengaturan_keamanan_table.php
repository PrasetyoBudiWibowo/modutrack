<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_pengaturan_keamanan', function (Blueprint $table) {
            $table->string('kunci', 60)->primary();
            $table->string('nilai', 50);
            $table->enum('tipe', ['ANGKA', 'YA_TIDAK']);
            $table->unsignedInteger('nilai_min')->nullable();
            $table->unsignedInteger('nilai_maks')->nullable();
            $table->string('kelompok', 30);
            $table->string('judul', 120);
            $table->text('keterangan')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();
        });

        Schema::create('riwayat_pengaturan_keamanan', function (Blueprint $table) {
            $table->bigIncrements('id_riwayat');
            $table->string('kunci', 60);
            $table->string('nilai_lama', 50);
            $table->string('nilai_baru', 50);

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kunci')->references('kunci')->on('master_pengaturan_keamanan')
                ->onUpdate('cascade');
            $table->index(['kunci', 'id_riwayat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pengaturan_keamanan');
        Schema::dropIfExists('master_pengaturan_keamanan');
    }
};
