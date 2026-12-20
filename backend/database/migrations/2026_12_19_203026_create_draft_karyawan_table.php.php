<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draft_karyawan', function (Blueprint $table) {
            $table->string('kd_draft')->primary();
            $table->string('kd_user', 50);
            $table->string('judul', 150)->nullable();
            $table->text('data')->nullable();
            $table->unsignedSmallInteger('langkah_terakhir')->default(1);
            $table->unsignedInteger('versi')->default(1);
            $table->enum('status', ['DRAFT', 'DISIMPAN', 'DIBUANG', 'KEDALUWARSA'])->default('DRAFT');
            $table->string('kd_karyawan')->nullable();
            $table->date('tgl_ubah');
            $table->time('waktu_ubah');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_user', 'status']);
            $table->index(['status', 'tgl_ubah']);
        });


        DB::statement("ALTER TABLE draft_karyawan ADD CONSTRAINT draft_karyawan_data_hanya_saat_draft
            CHECK (status = 'DRAFT' OR data IS NULL)");

        DB::statement("ALTER TABLE draft_karyawan ADD CONSTRAINT draft_karyawan_disimpan_punya_karyawan
            CHECK ((status = 'DISIMPAN') = (kd_karyawan IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('draft_karyawan');
    }
};