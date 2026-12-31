<?php

namespace App\Service;

use App\Models\PengaturanKeamanan;
use Illuminate\Support\Facades\Cache;

class PengaturanKeamananService
{
    private const CACHE_KEY = 'pengaturan_keamanan_nilai';

    private const NILAI_BAWAAN = [
        'login_maks_gagal'                  => '5',
        'login_menit_kunci'                 => '15',
        'login_ip_beda_kunci_akun'          => '3',
        'login_kunci_ke_suspend'            => '3',
        'login_menit_suspend'               => '1440',
        'login_hari_simpan_percobaan'       => '90',
        'sesi_menit_user'                   => '30',
        'sesi_menit_super_admin'            => '30',
        'sesi_jam_maks'                     => '12',
        'sandi_riwayat_jumlah'              => '5',
        'sandi_riwayat_simpan'              => '12',
        'sandi_kadaluarsa_hari'             => '90',
        'sandi_wajib_ganti_pertama'         => 'TIDAK',
        'sandi_min_karakter'                => '8',
        'sandi_wajib_huruf_besar_kecil'     => 'YA',
        'sandi_wajib_angka'                 => 'YA',
        'sandi_wajib_simbol'                => 'YA',
        'sesi_menit_user_android'           => '30',
        'sesi_menit_super_admin_android'    => '30',
        'sesi_jam_maks_android'             => '12',
    ];

    public function getSemuaNilaiPengaturanKeamanan(): array
    {
        $nilaiTersimpan = Cache::remember(self::CACHE_KEY, 60, function () {
            return PengaturanKeamanan::pluck('nilai', 'kunci')->all();
        });

        $semuaNilai = array_merge(self::NILAI_BAWAAN, $nilaiTersimpan);

        return $semuaNilai;
    }

    public function getNilaiAngkaPengaturanKeamanan(string $kunci): int
    {
        $semuaNilai = $this->getSemuaNilaiPengaturanKeamanan();
        $nilaiAngka = (int) ($semuaNilai[$kunci] ?? 0);

        return $nilaiAngka;
    }

    public function getNilaiYaTidakPengaturanKeamanan(string $kunci): bool
    {
        $semuaNilai = $this->getSemuaNilaiPengaturanKeamanan();
        $nilaiAktif = ($semuaNilai[$kunci] ?? 'TIDAK') === 'YA';

        return $nilaiAktif;
    }

    public function hapusCachePengaturanKeamanan(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
