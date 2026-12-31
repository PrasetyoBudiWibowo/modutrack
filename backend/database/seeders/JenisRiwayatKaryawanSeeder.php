<?php

namespace Database\Seeders;

class JenisRiwayatKaryawanSeeder extends ReferensiKaryawanSeederDasar
{
    private const DATA = [
        ['kd' => 'JRK-SISTEM-0001', 'kode' => 'DIBUAT',                'nama' => 'Dibuat',                   'keterangan' => 'Data karyawan pertama kali dibuat'],
        ['kd' => 'JRK-SISTEM-0002', 'kode' => 'UBAH_DATA_UMUM',        'nama' => 'Ubah data umum',           'keterangan' => 'Nama, nomor induk, nomor HP, atau data umum lain berubah'],
        ['kd' => 'JRK-SISTEM-0003', 'kode' => 'UBAH_PROFIL',           'nama' => 'Ubah profil',              'keterangan' => 'Data profil pribadi berubah'],
        ['kd' => 'JRK-SISTEM-0004', 'kode' => 'UBAH_IDENTITAS',        'nama' => 'Ubah identitas',           'keterangan' => 'Data identitas berubah (nilai disamarkan)'],
        ['kd' => 'JRK-SISTEM-0005', 'kode' => 'UBAH_ALAMAT',           'nama' => 'Ubah alamat',              'keterangan' => 'Alamat ditambah atau diubah'],
        ['kd' => 'JRK-SISTEM-0006', 'kode' => 'UBAH_KELUARGA',         'nama' => 'Ubah data keluarga',       'keterangan' => 'Data keluarga ditambah atau diubah'],
        ['kd' => 'JRK-SISTEM-0007', 'kode' => 'UBAH_REKENING',         'nama' => 'Ubah rekening',            'keterangan' => 'Rekening ditambah atau diubah (nilai disamarkan)'],
        ['kd' => 'JRK-SISTEM-0008', 'kode' => 'UBAH_PENDIDIKAN',       'nama' => 'Ubah pendidikan',          'keterangan' => 'Riwayat pendidikan ditambah atau diubah'],
        ['kd' => 'JRK-SISTEM-0009', 'kode' => 'UBAH_PENGALAMAN',       'nama' => 'Ubah pengalaman kerja',    'keterangan' => 'Pengalaman kerja ditambah atau diubah'],
        ['kd' => 'JRK-SISTEM-0010', 'kode' => 'UNGGAH_DOKUMEN',        'nama' => 'Unggah dokumen',           'keterangan' => 'Dokumen baru diunggah atau diganti versi'],
        ['kd' => 'JRK-SISTEM-0011', 'kode' => 'KONTRAK_BARU',          'nama' => 'Kontrak baru',             'keterangan' => 'Kontrak pertama atau kontrak di perusahaan baru'],
        ['kd' => 'JRK-SISTEM-0012', 'kode' => 'KONTRAK_DIPERPANJANG',  'nama' => 'Kontrak diperpanjang',     'keterangan' => 'Kontrak baru sebagai perpanjangan kontrak lama'],
        ['kd' => 'JRK-SISTEM-0013', 'kode' => 'KONTRAK_DIAKHIRI',      'nama' => 'Kontrak diakhiri',         'keterangan' => 'Kontrak ditutup (habis, diputus, atau mutasi)'],
        ['kd' => 'JRK-SISTEM-0014', 'kode' => 'DIANGKAT_TETAP',        'nama' => 'Diangkat tetap',           'keterangan' => 'Berubah menjadi karyawan tetap (PKWTT)'],
        ['kd' => 'JRK-SISTEM-0015', 'kode' => 'PENEMPATAN_BARU',       'nama' => 'Penempatan baru',          'keterangan' => 'Penempatan divisi, departemen, atau jabatan baru'],
        ['kd' => 'JRK-SISTEM-0016', 'kode' => 'PENEMPATAN_DIAKHIRI',   'nama' => 'Penempatan diakhiri',      'keterangan' => 'Penempatan lama ditutup'],
        ['kd' => 'JRK-SISTEM-0017', 'kode' => 'ATASAN_DIUBAH',         'nama' => 'Atasan diubah',            'keterangan' => 'Atasan langsung berganti'],
        ['kd' => 'JRK-SISTEM-0018', 'kode' => 'STATUS_KERJA_DIUBAH',   'nama' => 'Status kerja diubah',      'keterangan' => 'Aktif, cuti panjang, skorsing, atau keluar'],
        ['kd' => 'JRK-SISTEM-0019', 'kode' => 'DIBATALKAN',            'nama' => 'Data dibatalkan',          'keterangan' => 'Baris riwayat dibatalkan karena salah input'],
        ['kd' => 'JRK-SISTEM-0020', 'kode' => 'AKUN_DIBUAT',           'nama' => 'Akun login dibuat',        'keterangan' => 'Akun user dihubungkan ke karyawan'],
        ['kd' => 'JRK-SISTEM-0021', 'kode' => 'AKUN_DIPUTUS',          'nama' => 'Akun login diputus',       'keterangan' => 'Hubungan akun user dengan karyawan dilepas'],
        ['kd' => 'JRK-SISTEM-0022', 'kode' => 'KONTRAK_DIKOREKSI',     'nama' => 'Kontrak dikoreksi',        'keterangan' => 'Tanggal mulai atau selesai kontrak diperbaiki karena salah input'],
        ['kd' => 'JRK-SISTEM-0023', 'kode' => 'PENEMPATAN_DIKOREKSI',  'nama' => 'Penempatan dikoreksi',     'keterangan' => 'Tanggal mulai atau selesai penempatan diperbaiki karena salah input'],
        ['kd' => 'JRK-SISTEM-0024', 'kode' => 'ATASAN_DIKOREKSI',      'nama' => 'Atasan dikoreksi',         'keterangan' => 'Tanggal mulai atau selesai data atasan diperbaiki karena salah input'],
        ['kd' => 'JRK-SISTEM-0025', 'kode' => 'STATUS_KERJA_DIKOREKSI', 'nama' => 'Status kerja dikoreksi',  'keterangan' => 'Tanggal mulai atau selesai status kerja diperbaiki karena salah input'],
    ];

    public function run(): void
    {
        $data = array_map(fn($j) => $j + ['otomatis' => 'YA'], self::DATA);

        $this->isiReferensi('master_jenis_riwayat_karyawan', 'kd_jenis_riwayat', $data);
    }
}
