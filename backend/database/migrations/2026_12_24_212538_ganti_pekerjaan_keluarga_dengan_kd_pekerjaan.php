<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karyawan_keluarga', function (Blueprint $table) {
            $table->string('kd_pekerjaan')->nullable()->after('tgl_lahir');

            $table->foreign('kd_pekerjaan')->references('kd_pekerjaan')->on('master_pekerjaan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->index('kd_pekerjaan');

            $table->dropColumn('pekerjaan');
        });
    }

    public function down(): void
    {
        Schema::table('karyawan_keluarga', function (Blueprint $table) {
            $table->string('pekerjaan', 100)->nullable()->after('tgl_lahir');

            $table->dropForeign(['kd_pekerjaan']);
            $table->dropIndex(['kd_pekerjaan']);
            $table->dropColumn('kd_pekerjaan');
        });
    }
};
