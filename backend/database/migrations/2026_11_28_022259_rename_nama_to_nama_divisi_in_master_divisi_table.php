<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_divisi', function (Blueprint $table) {
            $table->renameColumn('nama', 'nama_divisi');
        });
    }

    public function down(): void
    {
        Schema::table('master_divisi', function (Blueprint $table) {
            $table->renameColumn('nama_divisi', 'nama');
        });
    }
};
