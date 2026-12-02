<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_user', function (Blueprint $table) {
            $table->dropColumn('password_tampil');
            $table->enum('wajib_ganti_password', ['YA', 'TIDAK'])->default('TIDAK')->after('password');
            $table->date('tgl_ganti_password')->nullable()->after('wajib_ganti_password');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_user', function (Blueprint $table) {
            $table->dropColumn(['wajib_ganti_password', 'tgl_ganti_password']);
            $table->string('password_tampil')->default('')->after('password');
        });
    }
};
