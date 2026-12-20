<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_jabatan', function (Blueprint $table) {
            $table->string('kd_departemen')->nullable()->after('kd_induk');

            $table->foreign('kd_departemen')->references('kd_departemen')->on('master_departemen')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index('kd_departemen');
        });
    }

    public function down(): void
    {
        Schema::table('master_jabatan', function (Blueprint $table) {
            $table->dropForeign(['kd_departemen']);
            $table->dropIndex(['kd_departemen']);
            $table->dropColumn('kd_departemen');
        });
    }
};
