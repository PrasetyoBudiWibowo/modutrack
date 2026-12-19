<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_hrd', function (Blueprint $table) {
            $table->string('kunci', 100)->primary();
            $table->text('nilai')->nullable();
            $table->enum('tipe', ['TEKS', 'ANGKA', 'YA_TIDAK', 'TANGGAL'])->default('TEKS');
            $table->text('keterangan')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();
        });

        DB::statement("ALTER TABLE pengaturan_hrd ADD CONSTRAINT pengaturan_hrd_kunci_format
            CHECK (kunci ~ '^[a-z0-9_]+$')");

        DB::statement("ALTER TABLE pengaturan_hrd ADD CONSTRAINT pengaturan_hrd_nilai_sesuai_tipe CHECK (
            nilai IS NULL
            OR tipe = 'TEKS'
            OR (tipe = 'ANGKA' AND nilai ~ '^-?[0-9]+(\.[0-9]+)?$')
            OR (tipe = 'YA_TIDAK' AND nilai IN ('YA', 'TIDAK'))
            OR (tipe = 'TANGGAL' AND nilai ~ '^[0-9]{4}-[0-9]{2}-[0-9]{2}$')
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_hrd');
    }
};
