<?php

namespace Database\Seeders;

class JenisPenempatanSeeder extends ReferensiKaryawanSeederDasar
{
    private const DATA = [
        ['kd' => 'JPN-SISTEM-0001', 'kode' => 'PENEMPATAN_AWAL',    'nama' => 'Penempatan awal',    'keterangan' => 'Penempatan pertama saat karyawan masuk'],
        ['kd' => 'JPN-SISTEM-0002', 'kode' => 'MUTASI',             'nama' => 'Mutasi',             'keterangan' => 'Pindah divisi, departemen, atau perusahaan'],
        ['kd' => 'JPN-SISTEM-0003', 'kode' => 'PROMOSI',            'nama' => 'Promosi',            'keterangan' => 'Naik ke jabatan yang lebih tinggi'],
        ['kd' => 'JPN-SISTEM-0004', 'kode' => 'DEMOSI',             'nama' => 'Demosi',             'keterangan' => 'Turun ke jabatan yang lebih rendah'],
        ['kd' => 'JPN-SISTEM-0005', 'kode' => 'ROTASI',             'nama' => 'Rotasi',             'keterangan' => 'Perpindahan setara tanpa perubahan tingkat jabatan'],
        ['kd' => 'JPN-SISTEM-0006', 'kode' => 'PERUBAHAN_STRUKTUR', 'nama' => 'Perubahan struktur', 'keterangan' => 'Akibat perubahan struktur organisasi'],
    ];

    public function run(): void
    {
        $this->isiReferensi('master_jenis_penempatan', 'kd_jenis_penempatan', self::DATA);
    }
}
