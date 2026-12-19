<?php

namespace Database\Seeders;

class HubunganKeluargaSeeder extends ReferensiKaryawanSeederDasar
{
    private const DATA = [
        ['kd' => 'HBK-SISTEM-0001', 'kode' => 'AYAH',     'nama' => 'Ayah',     'keterangan' => null],
        ['kd' => 'HBK-SISTEM-0002', 'kode' => 'IBU',      'nama' => 'Ibu',      'keterangan' => null],
        ['kd' => 'HBK-SISTEM-0003', 'kode' => 'PASANGAN', 'nama' => 'Pasangan', 'keterangan' => 'Suami atau istri'],
        ['kd' => 'HBK-SISTEM-0004', 'kode' => 'ANAK',     'nama' => 'Anak',     'keterangan' => null],
        ['kd' => 'HBK-SISTEM-0005', 'kode' => 'SAUDARA',  'nama' => 'Saudara',  'keterangan' => 'Kakak atau adik kandung'],
        ['kd' => 'HBK-SISTEM-0006', 'kode' => 'WALI',     'nama' => 'Wali',     'keterangan' => null],
        ['kd' => 'HBK-SISTEM-0007', 'kode' => 'LAINNYA',  'nama' => 'Lainnya',  'keterangan' => 'Hubungan keluarga lain atau kenalan'],
    ];

    public function run(): void
    {
        $this->isiReferensi('master_hubungan_keluarga', 'kd_hubungan', self::DATA);
    }
}
