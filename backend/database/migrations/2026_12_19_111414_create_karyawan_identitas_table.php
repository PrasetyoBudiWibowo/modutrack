<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_identitas', function (Blueprint $table) {
            $table->string('kd_karyawan')->primary();
            $table->text('no_ktp')->nullable();
            $table->string('no_ktp_hash', 64)->nullable();   // HMAC no_ktp, untuk cek duplikat
            $table->text('no_kk')->nullable();
            $table->text('no_npwp')->nullable();
            $table->text('no_bpjs_kesehatan')->nullable();
            $table->text('no_bpjs_ketenagakerjaan')->nullable();
            $table->text('no_paspor')->nullable();
            $table->date('masa_berlaku_paspor')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
        });

        // Satu KTP hanya boleh dimiliki satu karyawan
        DB::statement('CREATE UNIQUE INDEX karyawan_identitas_no_ktp_hash_unique ON karyawan_identitas (no_ktp_hash) WHERE no_ktp_hash IS NOT NULL');

        // no_ktp dan hash-nya harus terisi bersamaan
        DB::statement('ALTER TABLE karyawan_identitas ADD CONSTRAINT karyawan_identitas_ktp_dan_hash_konsisten
            CHECK ((no_ktp IS NULL) = (no_ktp_hash IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_identitas');
    }
};
