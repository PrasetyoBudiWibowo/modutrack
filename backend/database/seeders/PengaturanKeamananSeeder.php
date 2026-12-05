<?php

namespace Database\Seeders;

use App\Models\PengaturanKeamanan;
use Illuminate\Database\Seeder;

class PengaturanKeamananSeeder extends Seeder
{
    public function run(): void
    {
        $now = now('Asia/Jakarta');

        $daftar = [
            ['login_maks_gagal', '5', 'ANGKA', 1, 20, 'LOGIN', 'Maksimal gagal login', 'Jumlah gagal login berturut-turut sebelum akun dikunci sementara untuk IP tersebut.'],
            ['login_menit_kunci', '15', 'ANGKA', 1, 1440, 'LOGIN', 'Lama kunci login (menit)', 'Lama login dikunci setelah gagal berturut-turut.'],
            ['login_ip_beda_kunci_akun', '3', 'ANGKA', 2, 20, 'LOGIN', 'Jumlah IP berbeda untuk kunci akun', 'Jika gagal login datang dari sejumlah IP berbeda ini, akun dikunci dari semua IP.'],
            ['login_kunci_ke_suspend', '3', 'ANGKA', 0, 20, 'LOGIN', 'Jumlah kunci sebelum suspend otomatis', 'Setelah dikunci sebanyak ini dalam 24 jam, akun disuspend otomatis. Isi 0 untuk mematikan.'],
            ['login_menit_suspend', '1440', 'ANGKA', 5, 43200, 'LOGIN', 'Lama suspend otomatis (menit)', 'Lama akun disuspend ketika suspend otomatis berjalan.'],
            ['login_hari_simpan_percobaan', '90', 'ANGKA', 7, 3650, 'LOGIN', 'Lama simpan catatan percobaan login (hari)', 'Catatan percobaan login yang lebih lama dari ini dihapus otomatis oleh perintah pembersihan harian. Jangan terlalu pendek karena catatan ini dipakai untuk menghitung kunci dan suspend.'],
            ['sesi_menit_user', '30', 'ANGKA', 5, 1440, 'SESI', 'Batas tidak aktif user (menit)', 'Sesi berakhir jika user tidak beraktivitas selama ini.'],
            ['sesi_menit_super_admin', '30', 'ANGKA', 5, 1440, 'SESI', 'Batas tidak aktif super admin (menit)', 'Sesi super admin berakhir jika tidak beraktivitas selama ini.'],
            ['sesi_jam_maks', '12', 'ANGKA', 1, 72, 'SESI', 'Umur maksimal sesi (jam)', 'Sesi berakhir paksa setelah selama ini sejak login, walaupun aktif.'],
            ['sandi_riwayat_jumlah', '5', 'ANGKA', 0, 12, 'SANDI', 'Jumlah password lama yang tidak boleh dipakai ulang', 'User tidak boleh memakai lagi password yang termasuk dalam sekian password terakhirnya. Isi 0 untuk mematikan.'],
            ['sandi_riwayat_simpan', '12', 'ANGKA', 0, 24, 'SANDI', 'Jumlah riwayat password yang disimpan per user', 'Riwayat yang lebih lama dari jumlah ini dihapus otomatis dari tabel. Jumlah ini tidak boleh lebih kecil dari jumlah password yang tidak boleh dipakai ulang.'],
            ['sandi_kadaluarsa_hari', '90', 'ANGKA', 0, 365, 'SANDI', 'Masa berlaku password (hari)', 'Setelah sekian hari sejak password diganti, user wajib menggantinya. Isi 0 untuk mematikan kadaluarsa password.'],
            ['sandi_wajib_ganti_pertama', 'TIDAK', 'YA_TIDAK', null, null, 'SANDI', 'Wajib ganti sandi saat login pertama', 'Jika YA, user baru dan user yang sandinya direset wajib mengganti sandi sebelum memakai sistem.'],
            ['sandi_min_karakter', '8', 'ANGKA', 8, 64, 'SANDI', 'Minimal karakter password', 'Panjang minimal password baru. Berlaku untuk ganti password, reset password, dan user baru. Password yang sudah ada tidak diperiksa ulang.'],
            ['sandi_wajib_huruf_besar_kecil', 'YA', 'YA_TIDAK', null, null, 'SANDI', 'Wajib huruf besar dan huruf kecil', 'Jika YA, password baru harus mengandung huruf besar (A-Z) dan huruf kecil (a-z).'],
            ['sandi_wajib_angka', 'YA', 'YA_TIDAK', null, null, 'SANDI', 'Wajib memakai angka', 'Jika YA, password baru harus mengandung minimal satu angka (0-9).'],
            ['sandi_wajib_simbol', 'YA', 'YA_TIDAK', null, null, 'SANDI', 'Wajib memakai karakter khusus', 'Jika YA, password baru harus mengandung minimal satu karakter khusus, contoh: # @ ! %.'],
        ];

        foreach ($daftar as [$kunci, $nilai, $tipe, $min, $maks, $kelompok, $judul, $keterangan]) {
            PengaturanKeamanan::firstOrCreate(
                ['kunci' => $kunci],
                [
                    'nilai'       => $nilai,
                    'tipe'        => $tipe,
                    'nilai_min'   => $min,
                    'nilai_maks'  => $maks,
                    'kelompok'    => $kelompok,
                    'judul'       => $judul,
                    'keterangan'  => $keterangan,
                    'tgl_input'   => $now->toDateString(),
                    'waktu_input' => $now->format('H:i:s'),
                    'user_input'  => 'SISTEM',
                ]
            );
        }
    }
}
