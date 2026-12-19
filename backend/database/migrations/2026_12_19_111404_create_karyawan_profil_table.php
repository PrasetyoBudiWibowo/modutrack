<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_profil', function (Blueprint $table) {
            $table->string('kd_karyawan')->primary();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->string('agama', 30)->nullable();
            $table->string('status_pernikahan', 30)->nullable();
            $table->string('golongan_darah', 3)->nullable();
            $table->string('kewarganegaraan', 60)->nullable();
            $table->string('email_pribadi', 150)->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
        });

        DB::statement("ALTER TABLE karyawan_profil ADD CONSTRAINT karyawan_profil_golongan_darah_valid
            CHECK (golongan_darah IS NULL OR golongan_darah IN ('A', 'B', 'AB', 'O'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_profil');
    }
};
