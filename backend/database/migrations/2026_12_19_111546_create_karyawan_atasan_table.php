<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_atasan', function (Blueprint $table) {
            $table->string('kd_karyawan_atasan')->primary();
            $table->string('kd_karyawan');
            $table->string('kd_atasan');
            $table->enum('sumber', ['USULAN_POHON', 'MANUAL'])->default('MANUAL');
            $table->date('tgl_mulai');
            $table->date('tgl_selesai')->nullable();      // kosong = masih berjalan
            $table->text('alasan')->nullable();
            $table->enum('dibatalkan', ['YA', 'TIDAK'])->default('TIDAK');
            $table->text('alasan_batal')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_atasan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_karyawan', 'tgl_mulai']);
            $table->index('kd_atasan');
        });

        DB::statement('ALTER TABLE karyawan_atasan ADD CONSTRAINT karyawan_atasan_bukan_diri_sendiri
            CHECK (kd_atasan <> kd_karyawan)');

        DB::statement('ALTER TABLE karyawan_atasan ADD CONSTRAINT karyawan_atasan_tanggal_wajar
            CHECK (tgl_selesai IS NULL OR tgl_selesai >= tgl_mulai)');

        DB::statement("ALTER TABLE karyawan_atasan ADD CONSTRAINT karyawan_atasan_alasan_batal_wajib
            CHECK (dibatalkan = 'TIDAK' OR alasan_batal IS NOT NULL)");

        DB::statement("ALTER TABLE karyawan_atasan ADD CONSTRAINT karyawan_atasan_tidak_tumpang_tindih
            EXCLUDE USING gist (
                kd_karyawan WITH =,
                daterange(tgl_mulai, tgl_selesai, '[]') WITH &&
            ) WHERE (dibatalkan = 'TIDAK')");
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_atasan');
    }
};
