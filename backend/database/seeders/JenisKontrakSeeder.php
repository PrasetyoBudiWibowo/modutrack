<?php

namespace Database\Seeders;

class JenisKontrakSeeder extends ReferensiKaryawanSeederDasar
{
    private const DATA = [
        [
            'kd' => 'JKT-SISTEM-0001',
            'kode' => 'PKWT',
            'nama' => 'PKWT (Kontrak)',
            'keterangan' => 'Perjanjian Kerja Waktu Tertentu. Batas total 60 bulan termasuk perpanjangan; konfirmasi dengan HRD.',
            'wajib_tanggal' => 'YA',
            'wajib_dokumen' => 'YA',
            'maks_perpanjangan' => null,
            'maks_total_bulan' => 60,
            'aksi_batas' => 'BLOKIR',
            'hari_peringatan' => null,
        ],
        [
            'kd' => 'JKT-SISTEM-0002',
            'kode' => 'PKWTT',
            'nama' => 'PKWTT (Karyawan Tetap)',
            'keterangan' => 'Perjanjian Kerja Waktu Tidak Tertentu. Tanggal mulai dan akhir boleh kosong.',
            'wajib_tanggal' => 'TIDAK',
            'wajib_dokumen' => 'YA',
            'maks_perpanjangan' => null,
            'maks_total_bulan' => null,
            'aksi_batas' => 'PERINGATAN',
            'hari_peringatan' => null,
        ],
        [
            'kd' => 'JKT-SISTEM-0003',
            'kode' => 'HARIAN',
            'nama' => 'Harian',
            'keterangan' => 'Perjanjian kerja harian. Pengecekan 21 hari dalam 3 bulan menunggu modul absensi.',
            'wajib_tanggal' => 'YA',
            'wajib_dokumen' => 'YA',
            'maks_perpanjangan' => null,
            'maks_total_bulan' => null,
            'aksi_batas' => 'PERINGATAN',
            'hari_peringatan' => null,
        ],
        [
            'kd' => 'JKT-SISTEM-0004',
            'kode' => 'MAGANG',
            'nama' => 'Magang',
            'keterangan' => 'Peserta magang. Durasi maksimal menunggu ketetapan HRD.',
            'wajib_tanggal' => 'YA',
            'wajib_dokumen' => 'YA',
            'maks_perpanjangan' => null,
            'maks_total_bulan' => null,
            'aksi_batas' => 'PERINGATAN',
            'hari_peringatan' => null,
        ],
    ];

    public function run(): void
    {
        $this->isiReferensi('master_jenis_kontrak', 'kd_jenis_kontrak', self::DATA);
    }
}
