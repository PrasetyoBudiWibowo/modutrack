<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_menu', function (Blueprint $table) {
            $table->string('platform', 10)->default('KEDUANYA');
        });

        DB::statement("ALTER TABLE master_menu ADD CONSTRAINT master_menu_platform_check CHECK (platform IN ('WEB','ANDROID','KEDUANYA'))");

        Schema::table('tbl_user', function (Blueprint $table) {
            $table->string('boleh_login_web', 5)->default('YA');
            $table->string('boleh_login_android', 5)->default('YA');
        });

        DB::statement("ALTER TABLE tbl_user ADD CONSTRAINT tbl_user_boleh_login_web_check CHECK (boleh_login_web IN ('YA','TIDAK'))");
        DB::statement("ALTER TABLE tbl_user ADD CONSTRAINT tbl_user_boleh_login_android_check CHECK (boleh_login_android IN ('YA','TIDAK'))");
        DB::statement("ALTER TABLE tbl_user ADD CONSTRAINT tbl_user_minimal_satu_platform_check CHECK (boleh_login_web = 'YA' OR boleh_login_android = 'YA')");
        $sekarang = now('Asia/Jakarta');

        $daftar = [
            ['sesi_menit_user', 'sesi_menit_user_android', 'Batas tidak aktif user, Android (menit)', 'Sesi Android berakhir jika user tidak beraktivitas selama ini.'],
            ['sesi_menit_super_admin', 'sesi_menit_super_admin_android', 'Batas tidak aktif super admin, Android (menit)', 'Sesi Android super admin berakhir jika tidak beraktivitas selama ini.'],
            ['sesi_jam_maks', 'sesi_jam_maks_android', 'Umur maksimal sesi Android (jam)', 'Sesi Android berakhir paksa setelah selama ini sejak login, walaupun aktif.'],
        ];

        foreach ($daftar as [$kunciWeb, $kunciAndroid, $judul, $keterangan]) {
            $web = DB::table('master_pengaturan_keamanan')->where('kunci', $kunciWeb)->first();

            if (!$web || DB::table('master_pengaturan_keamanan')->where('kunci', $kunciAndroid)->exists()) {
                continue;
            }

            DB::table('master_pengaturan_keamanan')->insert([
                'kunci'       => $kunciAndroid,
                'nilai'       => $web->nilai,
                'tipe'        => $web->tipe,
                'nilai_min'   => $web->nilai_min,
                'nilai_maks'  => $web->nilai_maks,
                'kelompok'    => $web->kelompok,
                'judul'       => $judul,
                'keterangan'  => $keterangan,
                'tgl_input'   => $sekarang->toDateString(),
                'waktu_input' => $sekarang->format('H:i:s'),
                'user_input'  => 'SISTEM',
            ]);
        }
        DB::table('master_pengaturan_keamanan')->where('kunci', 'sesi_menit_user')
            ->update(['judul' => 'Batas tidak aktif user, Web (menit)']);
        DB::table('master_pengaturan_keamanan')->where('kunci', 'sesi_menit_super_admin')
            ->update(['judul' => 'Batas tidak aktif super admin, Web (menit)']);
        DB::table('master_pengaturan_keamanan')->where('kunci', 'sesi_jam_maks')
            ->update(['judul' => 'Umur maksimal sesi Web (jam)']);
    }

    public function down(): void
    {
        DB::table('master_pengaturan_keamanan')->whereIn('kunci', [
            'sesi_menit_user_android',
            'sesi_menit_super_admin_android',
            'sesi_jam_maks_android',
        ])->delete();

        DB::statement('ALTER TABLE tbl_user DROP CONSTRAINT IF EXISTS tbl_user_minimal_satu_platform_check');
        DB::statement('ALTER TABLE tbl_user DROP CONSTRAINT IF EXISTS tbl_user_boleh_login_android_check');
        DB::statement('ALTER TABLE tbl_user DROP CONSTRAINT IF EXISTS tbl_user_boleh_login_web_check');

        Schema::table('tbl_user', function (Blueprint $table) {
            $table->dropColumn(['boleh_login_web', 'boleh_login_android']);
        });

        DB::statement('ALTER TABLE master_menu DROP CONSTRAINT IF EXISTS master_menu_platform_check');

        Schema::table('master_menu', function (Blueprint $table) {
            $table->dropColumn('platform');
        });
    }
};
