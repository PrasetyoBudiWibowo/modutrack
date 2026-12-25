<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_draft_berkas', function (Blueprint $table) {
            $table->string('kd_berkas')->primary();
            $table->string('kd_draft');
            $table->enum('jenis', ['FOTO']);
            $table->string('nama_file_asli', 255);
            $table->string('path_penyimpanan', 500);
            $table->string('path_thumbnail', 500)->nullable();
            $table->string('mime', 100);
            $table->unsignedBigInteger('ukuran_byte');
            $table->string('checksum', 64);

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_draft')->references('kd_draft')->on('draft_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->unique(['kd_draft', 'jenis']);
            $table->unique('path_penyimpanan');
        });

        DB::statement("ALTER TABLE karyawan_draft_berkas ADD CONSTRAINT karyawan_draft_berkas_mime_valid
            CHECK (mime IN ('image/jpeg', 'image/png'))");

        DB::statement('ALTER TABLE karyawan_draft_berkas ADD CONSTRAINT karyawan_draft_berkas_ukuran_valid
            CHECK (ukuran_byte > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_draft_berkas');
    }
};
