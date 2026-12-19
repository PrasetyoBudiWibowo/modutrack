<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penunjuk ke riwayat dipasang setelah tabel riwayat ada,
     * karena tabel riwayat sendiri merujuk master_karyawan.
     */
    public function up(): void
    {
        Schema::table('master_karyawan', function (Blueprint $table) {
            $table->foreign('kd_kontrak_terbaru')->references('kd_kontrak')->on('karyawan_kontrak')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_penempatan_berlaku')->references('kd_penempatan')->on('karyawan_penempatan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_status_kerja_berlaku')->references('kd_status_kerja')->on('karyawan_status_kerja')
                ->onUpdate('cascade')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('master_karyawan', function (Blueprint $table) {
            $table->dropForeign(['kd_kontrak_terbaru']);
            $table->dropForeign(['kd_penempatan_berlaku']);
            $table->dropForeign(['kd_status_kerja_berlaku']);
        });
    }
};
