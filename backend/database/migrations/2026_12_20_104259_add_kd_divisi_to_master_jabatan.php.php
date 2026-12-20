<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_jabatan', function (Blueprint $table) {
            $table->string('kd_divisi')->nullable()->after('kd_induk');

            $table->foreign('kd_divisi')->references('kd_divisi')->on('master_divisi')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index('kd_divisi');
        });

        DB::statement('
            UPDATE master_jabatan j
            SET kd_divisi = d.kd_divisi
            FROM master_departemen d
            WHERE j.kd_departemen = d.kd_departemen AND d.kd_divisi IS NOT NULL
        ');
    }

    public function down(): void
    {
        Schema::table('master_jabatan', function (Blueprint $table) {
            $table->dropForeign(['kd_divisi']);
            $table->dropIndex(['kd_divisi']);
            $table->dropColumn('kd_divisi');
        });
    }
};
