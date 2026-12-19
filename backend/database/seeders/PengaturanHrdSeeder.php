<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PengaturanHrdSeeder extends Seeder
{

    private const DATA = [
        [
            'kunci' => 'arsip_setelah_hari',
            'tipe' => 'ANGKA',
            'nilai' => '30',
            'keterangan' => 'SEMENTARA, belum disetujui HRD. Jeda (hari) setelah status Keluar berlaku sampai berkas dipindah ke arsip.',
        ],
        [
            'kunci' => 'retensi_default_bulan',
            'tipe' => 'ANGKA',
            'nilai' => '60',
            'keterangan' => 'SEMENTARA, belum disetujui HRD. Masa simpan (bulan) berkas bila kategorinya tidak punya masa simpan sendiri.',
        ],
        [
            'kunci' => 'maks_total_bulan_magang',
            'tipe' => 'ANGKA',
            'nilai' => null,
            'keterangan' => 'Durasi maksimal magang (bulan). Kosong sampai HRD menetapkan.',
        ],
    ];

    public function run(): void
    {
        $now = now();

        foreach (self::DATA as $p) {
            $sudahAda = DB::table('pengaturan_hrd')->where('kunci', $p['kunci'])->exists();

            if ($sudahAda) {
                continue;
            }

            DB::table('pengaturan_hrd')->insert($p + [
                'tgl_input'   => $now->toDateString(),
                'waktu_input' => $now->format('H:i:s'),
                'user_input'  => 'SYSTEM',
            ]);
        }
    }
}
