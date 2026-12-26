<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TUNGGAL = ['PAS_FOTO', 'KTP', 'KK', 'NPWP', 'BPJS'];

    public function up(): void
    {
        Schema::table('master_kategori_berkas', function (Blueprint $table) {
            $table->enum('boleh_banyak', ['YA', 'TIDAK'])->default('YA')->after('punya_kedaluwarsa');
        });

        DB::table('master_kategori_berkas')
            ->whereIn(DB::raw('UPPER(kode)'), self::TUNGGAL)
            ->update(['boleh_banyak' => 'TIDAK']);
    }

    public function down(): void
    {
        Schema::table('master_kategori_berkas', function (Blueprint $table) {
            $table->dropColumn('boleh_banyak');
        });
    }
};
