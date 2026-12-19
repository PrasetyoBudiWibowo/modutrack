<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_rekening', function (Blueprint $table) {
            $table->string('kd_rekening')->primary();
            $table->string('kd_karyawan');
            $table->string('kd_bank');
            $table->text('no_rekening');
            $table->string('atas_nama', 150);
            $table->string('cabang_bank', 150)->nullable();
            $table->enum('utama', ['YA', 'TIDAK'])->default('TIDAK');
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_bank')->references('kd_bank')->on('master_bank')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index('kd_karyawan');
        });

        // Satu rekening utama aktif per karyawan
        DB::statement("CREATE UNIQUE INDEX karyawan_rekening_satu_utama ON karyawan_rekening (kd_karyawan) WHERE utama = 'YA' AND status = 'AKTIF'");
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_rekening');
    }
};
