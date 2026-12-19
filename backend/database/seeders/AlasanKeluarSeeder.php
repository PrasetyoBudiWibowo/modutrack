<?php

namespace Database\Seeders;

class AlasanKeluarSeeder extends ReferensiKaryawanSeederDasar
{
    private const DATA = [
        ['kd' => 'AKL-SISTEM-0001', 'kode' => 'RESIGN',        'nama' => 'Mengundurkan diri',  'keterangan' => 'Karyawan mengajukan pengunduran diri',     'bisa_dipekerjakan_lagi' => 'YA'],
        ['kd' => 'AKL-SISTEM-0002', 'kode' => 'HABIS_KONTRAK', 'nama' => 'Kontrak berakhir',   'keterangan' => 'Kontrak habis dan tidak diperpanjang',     'bisa_dipekerjakan_lagi' => 'YA'],
        ['kd' => 'AKL-SISTEM-0003', 'kode' => 'PHK',           'nama' => 'PHK',                'keterangan' => 'Pemutusan hubungan kerja oleh perusahaan', 'bisa_dipekerjakan_lagi' => 'YA'],
        ['kd' => 'AKL-SISTEM-0004', 'kode' => 'PENSIUN',       'nama' => 'Pensiun',            'keterangan' => 'Mencapai usia pensiun',                    'bisa_dipekerjakan_lagi' => 'YA'],
        ['kd' => 'AKL-SISTEM-0005', 'kode' => 'DIPECAT',       'nama' => 'Diberhentikan',      'keterangan' => 'Diberhentikan karena pelanggaran',         'bisa_dipekerjakan_lagi' => 'TIDAK'],
        ['kd' => 'AKL-SISTEM-0006', 'kode' => 'MENINGGAL',     'nama' => 'Meninggal dunia',    'keterangan' => 'Karyawan meninggal dunia',                 'bisa_dipekerjakan_lagi' => 'TIDAK'],
    ];

    public function run(): void
    {
        $this->isiReferensi('master_alasan_keluar', 'kd_alasan_keluar', self::DATA);
    }
}
