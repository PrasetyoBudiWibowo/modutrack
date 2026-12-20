<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karyawan_kontrak', function (Blueprint $table) {
            $table->date('tgl_bergabung')->nullable()->after('tgl_efektif');
        });
    }

    public function down(): void
    {
        Schema::table('karyawan_kontrak', function (Blueprint $table) {
            $table->dropColumn('tgl_bergabung');
        });
    }
};
