<?php

namespace Database\Seeders;

class JenjangPendidikanSeeder extends ReferensiKaryawanSeederDasar
{
    private const DATA = [
        ['kd' => 'JJP-SISTEM-0001', 'kode' => 'SD',  'nama' => 'SD / sederajat',            'keterangan' => null, 'urutan' => 1],
        ['kd' => 'JJP-SISTEM-0002', 'kode' => 'SMP', 'nama' => 'SMP / sederajat',           'keterangan' => null, 'urutan' => 2],
        ['kd' => 'JJP-SISTEM-0003', 'kode' => 'SMA', 'nama' => 'SMA / SMK / sederajat',     'keterangan' => null, 'urutan' => 3],
        ['kd' => 'JJP-SISTEM-0004', 'kode' => 'D1',  'nama' => 'Diploma 1',                 'keterangan' => null, 'urutan' => 4],
        ['kd' => 'JJP-SISTEM-0005', 'kode' => 'D2',  'nama' => 'Diploma 2',                 'keterangan' => null, 'urutan' => 5],
        ['kd' => 'JJP-SISTEM-0006', 'kode' => 'D3',  'nama' => 'Diploma 3',                 'keterangan' => null, 'urutan' => 6],
        ['kd' => 'JJP-SISTEM-0007', 'kode' => 'D4',  'nama' => 'Diploma 4',                 'keterangan' => null, 'urutan' => 7],
        ['kd' => 'JJP-SISTEM-0008', 'kode' => 'S1',  'nama' => 'Sarjana (S1)',              'keterangan' => null, 'urutan' => 8],
        ['kd' => 'JJP-SISTEM-0009', 'kode' => 'S2',  'nama' => 'Magister (S2)',             'keterangan' => null, 'urutan' => 9],
        ['kd' => 'JJP-SISTEM-0010', 'kode' => 'S3',  'nama' => 'Doktor (S3)',               'keterangan' => null, 'urutan' => 10],
    ];

    public function run(): void
    {
        $this->isiReferensi('master_jenjang_pendidikan', 'kd_jenjang', self::DATA);
    }
}
