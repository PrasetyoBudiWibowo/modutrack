<?php

namespace Database\Seeders;

class KategoriBerkasSeeder extends ReferensiKaryawanSeederDasar
{
    private const DATA = [
        ['kd' => 'KBK-SISTEM-0001', 'kode' => 'KONTRAK',          'nama' => 'Kontrak kerja',          'keterangan' => 'Dokumen kontrak, dilampirkan pada kontrak',   'sensitivitas' => 'SANGAT_SENSITIF', 'punya_kedaluwarsa' => 'YA',    'boleh_banyak' => 'YA', 'bawaan_sistem' => 'YA',    'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0002', 'kode' => 'SK_PENEMPATAN',    'nama' => 'SK penempatan',          'keterangan' => 'SK mutasi, promosi, dan penempatan lain',     'sensitivitas' => 'SENSITIF',        'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'YA', 'bawaan_sistem' => 'YA',    'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0003', 'kode' => 'KTP',              'nama' => 'KTP',                    'keterangan' => 'Kartu tanda penduduk',                        'sensitivitas' => 'SANGAT_SENSITIF', 'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'TIDAK', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0004', 'kode' => 'KK',               'nama' => 'Kartu keluarga',         'keterangan' => 'Kartu keluarga',                              'sensitivitas' => 'SANGAT_SENSITIF', 'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'TIDAK', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0005', 'kode' => 'NPWP',             'nama' => 'NPWP',                   'keterangan' => 'Nomor pokok wajib pajak',                     'sensitivitas' => 'SANGAT_SENSITIF', 'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'TIDAK', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0006', 'kode' => 'BPJS',             'nama' => 'Kartu BPJS',             'keterangan' => 'BPJS Kesehatan dan Ketenagakerjaan',          'sensitivitas' => 'SENSITIF',        'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'TIDAK', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0007', 'kode' => 'IJAZAH',           'nama' => 'Ijazah dan transkrip',   'keterangan' => 'Ijazah dan transkrip nilai',                  'sensitivitas' => 'SENSITIF',        'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'YA', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0008', 'kode' => 'SERTIFIKAT',       'nama' => 'Sertifikat',             'keterangan' => 'Sertifikat pelatihan dan keahlian',           'sensitivitas' => 'BIASA',           'punya_kedaluwarsa' => 'YA',    'boleh_banyak' => 'YA', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0009', 'kode' => 'CV',               'nama' => 'Curriculum vitae',       'keterangan' => 'CV dan lamaran',                              'sensitivitas' => 'SENSITIF',        'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'YA', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0010', 'kode' => 'PAS_FOTO',         'nama' => 'Pas foto',               'keterangan' => 'Pas foto karyawan',                           'sensitivitas' => 'BIASA',           'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'TIDAK', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0011', 'kode' => 'SURAT_PERINGATAN', 'nama' => 'Surat peringatan',       'keterangan' => 'Surat peringatan dan sanksi',                 'sensitivitas' => 'SANGAT_SENSITIF', 'punya_kedaluwarsa' => 'YA',    'boleh_banyak' => 'YA', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0012', 'kode' => 'SURAT_KETERANGAN', 'nama' => 'Surat keterangan',       'keterangan' => 'Surat keterangan kerja dan sejenisnya',       'sensitivitas' => 'SENSITIF',        'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'YA', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
        ['kd' => 'KBK-SISTEM-0013', 'kode' => 'LAINNYA',          'nama' => 'Lainnya',                'keterangan' => 'Berkas yang tidak masuk kategori lain',       'sensitivitas' => 'SENSITIF',        'punya_kedaluwarsa' => 'TIDAK', 'boleh_banyak' => 'YA', 'bawaan_sistem' => 'TIDAK', 'lama_simpan_bulan' => null],
    ];

    public function run(): void
    {
        $this->isiReferensi('master_kategori_berkas', 'kd_kategori_berkas', self::DATA);
    }
}
