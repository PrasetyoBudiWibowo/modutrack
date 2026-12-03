<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BATAS_HARI_BAWAAN = 90;

    public function up(): void
    {
        Schema::table('tbl_user', function (Blueprint $table) {
            $table->date('tgl_kadaluarsa_password')->nullable()->after('tgl_ganti_password');
        });

        $nilaiTersimpan = DB::table('master_pengaturan_keamanan')
            ->where('kunci', 'sandi_kadaluarsa_hari')
            ->value('nilai');

        $batasHari = $nilaiTersimpan === null ? self::BATAS_HARI_BAWAAN : (int) $nilaiTersimpan;

        if ($batasHari > 0) {
            DB::table('tbl_user')
                ->where('wajib_ganti_password', 'TIDAK')
                ->update([
                    'tgl_kadaluarsa_password' => now('Asia/Jakarta')->addDays($batasHari)->toDateString(),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('tbl_user', function (Blueprint $table) {
            $table->dropColumn('tgl_kadaluarsa_password');
        });
    }
};
