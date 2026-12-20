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
        [
            'kunci' => 'sinkron_karyawan_aktif',
            'tipe' => 'YA_TIDAK',
            'nilai' => 'YA',
            'keterangan' => 'Tugas harian karyawan:sinkron. YA = berjalan otomatis; TIDAK = dihentikan (jalankan manual bila perlu).',
        ],
        [
            'kunci' => 'sinkron_karyawan_jam',
            'tipe' => 'TEKS',
            'nilai' => '00:10',
            'keterangan' => 'Jam tugas harian karyawan:sinkron berjalan (format JJ:MM, waktu Jakarta). Disarankan sedikit setelah tengah malam.',
        ],
        [
            'kunci' => 'sinkron_karyawan_terakhir',
            'tipe' => 'TANGGAL',
            'nilai' => null,
            'keterangan' => 'Dicatat otomatis oleh sistem: tanggal terakhir tugas harian karyawan:sinkron selesai berjalan. Jangan diubah manual.',
        ],
        [
            'kunci' => 'draft_karyawan_retensi_hari',
            'tipe' => 'ANGKA',
            'nilai' => '30',
            'keterangan' => 'SEMENTARA, belum disetujui HRD. Draft karyawan yang tidak disentuh selama sekian hari dikosongkan otomatis (isinya memuat data pribadi). 1 sampai 365.',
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