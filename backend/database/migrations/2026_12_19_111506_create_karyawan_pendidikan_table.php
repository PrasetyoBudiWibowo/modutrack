<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_pendidikan', function (Blueprint $table) {
            $table->string('kd_pendidikan')->primary();
            $table->string('kd_karyawan');
            $table->string('kd_jenjang');
            $table->string('nama_institusi', 200);
            $table->string('jurusan', 150)->nullable();
            $table->unsignedSmallInteger('tahun_masuk')->nullable();
            $table->unsignedSmallInteger('tahun_lulus')->nullable();
            $table->string('nilai_akhir', 20)->nullable();
            $table->string('no_ijazah', 100)->nullable();
            $table->enum('status', ['AKTIF', 'TIDAK'])->default('AKTIF');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_jenjang')->references('kd_jenjang')->on('master_jenjang_pendidikan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index('kd_karyawan');
        });

        DB::statement('ALTER TABLE karyawan_pendidikan ADD CONSTRAINT karyawan_pendidikan_tahun_wajar
            CHECK (tahun_masuk IS NULL OR tahun_lulus IS NULL OR tahun_lulus >= tahun_masuk)');
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_pendidikan');
    }
};
