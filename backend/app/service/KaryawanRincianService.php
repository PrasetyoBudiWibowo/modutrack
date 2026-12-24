<?php

namespace App\Service;

use App\Models\KaryawanAlamat;
use App\Models\KaryawanKeluarga;
use App\Models\KaryawanPendidikan;
use App\Models\KaryawanPengalaman;
use App\Models\KaryawanRekening;
use App\Models\MasterKaryawan;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\DataPribadiKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class KaryawanRincianService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanKaryawan, PeriodeKaryawan, DataPribadiKaryawan;

    private const KOSONG_WILAYAH = [
        'kd_provinsi' => null,
        'kd_kabupaten_kota' => null,
        'kd_kecamatan' => null,
        'mode_desa' => null,
        'kd_village' => null,
        'nama_desa_manual' => null,
    ];

    private const WILAYAH = [
        'provinsi'  => ['table' => 'tbl_master_provinsi',       'parent' => null,                'key' => 'kd_provinsi',       'nama' => 'nama_provinsi'],
        'kota'      => ['table' => 'tbl_master_kabupaten_kota', 'parent' => 'kd_provinsi',       'key' => 'kd_kabupaten_kota', 'nama' => 'nama_kabupaten_kota'],
        'kecamatan' => ['table' => 'tbl_master_kecamatan',      'parent' => 'kd_kabupaten_kota', 'key' => 'kd_kecamatan',      'nama' => 'nama_kecamatan'],
        'desa'      => ['table' => 'tbl_master_village',        'parent' => 'kd_kecamatan',      'key' => 'kd_village',        'nama' => 'nama_village'],
    ];

    /** @return array<string,mixed> */
    private function konfig(string $bagian): array
    {
        $semua = [
            'alamat' => [
                'model' => KaryawanAlamat::class,
                'pk' => 'kd_alamat',
                'prefix' => 'ALM',
                'bagian' => 'ALAMAT',
                'riwayat' => 'UBAH_ALAMAT',
                'nama' => 'Alamat',
                'kolom' => ['jenis', 'alamat', 'rt', 'rw', 'kode_pos', 'kd_provinsi', 'kd_kabupaten_kota', 'kd_kecamatan', 'mode_desa', 'kd_village', 'nama_desa_manual'],
                'teks'  => ['alamat', 'rt', 'rw', 'kode_pos', 'nama_desa_manual'],
                'wajib' => ['jenis' => 'Jenis alamat', 'alamat' => 'Alamat'],
                'maks'  => ['alamat' => 500, 'nama_desa_manual' => 150],
            ],
            'keluarga' => [
                'model' => KaryawanKeluarga::class,
                'pk' => 'kd_keluarga',
                'prefix' => 'KEL',
                'bagian' => 'KELUARGA',
                'riwayat' => 'UBAH_KELUARGA',
                'nama' => 'Data keluarga',
                'kolom' => ['kd_hubungan', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tgl_lahir', 'kd_pekerjaan', 'no_hp', 'tanggungan', 'kontak_darurat', 'kd_karyawan_terkait'],
                'teks'  => ['nama', 'tempat_lahir'],
                'wajib' => ['kd_hubungan' => 'Hubungan keluarga', 'nama' => 'Nama'],
                'maks'  => ['nama' => 150, 'tempat_lahir' => 100],
            ],
            'rekening' => [
                'model' => KaryawanRekening::class,
                'pk' => 'kd_rekening',
                'prefix' => 'REK',
                'bagian' => 'REKENING',
                'riwayat' => 'UBAH_REKENING',
                'nama' => 'Rekening',
                'kolom' => ['kd_bank', 'no_rekening', 'atas_nama', 'cabang_bank', 'utama'],
                'teks'  => ['atas_nama', 'cabang_bank'],
                'wajib' => ['kd_bank' => 'Bank', 'no_rekening' => 'Nomor rekening', 'atas_nama' => 'Atas nama'],
                'maks'  => ['atas_nama' => 150, 'cabang_bank' => 150],
            ],
            'pendidikan' => [
                'model' => KaryawanPendidikan::class,
                'pk' => 'kd_pendidikan',
                'prefix' => 'PND',
                'bagian' => 'PENDIDIKAN',
                'riwayat' => 'UBAH_PENDIDIKAN',
                'nama' => 'Pendidikan',
                'kolom' => ['kd_jenjang', 'nama_institusi', 'jurusan', 'tahun_masuk', 'tahun_lulus', 'nilai_akhir', 'no_ijazah'],
                'teks'  => ['nama_institusi', 'jurusan', 'nilai_akhir', 'no_ijazah'],
                'wajib' => ['kd_jenjang' => 'Jenjang pendidikan', 'nama_institusi' => 'Nama institusi'],
                'maks'  => ['nama_institusi' => 200, 'jurusan' => 150, 'nilai_akhir' => 20, 'no_ijazah' => 100],
            ],
            'pengalaman' => [
                'model' => KaryawanPengalaman::class,
                'pk' => 'kd_pengalaman',
                'prefix' => 'PGL',
                'bagian' => 'PENGALAMAN',
                'riwayat' => 'UBAH_PENGALAMAN',
                'nama' => 'Pengalaman kerja',
                'kolom' => ['nama_perusahaan', 'jabatan', 'tgl_mulai', 'tgl_selesai', 'alasan_keluar', 'keterangan'],
                'teks'  => ['nama_perusahaan', 'jabatan', 'alasan_keluar', 'keterangan'],
                'wajib' => ['nama_perusahaan' => 'Nama perusahaan'],
                'maks'  => ['nama_perusahaan' => 200, 'jabatan' => 150, 'alasan_keluar' => 1000, 'keterangan' => 1000],
            ],
        ];

        $this->pastikan(isset($semua[$bagian]), 'Bagian data tidak dikenal', 404);

        return $semua[$bagian];
    }

    private function ada(string $tabel, array $syarat): bool
    {
        return DB::table($tabel)->where($syarat)->exists();
    }

    // ============================================================ penyiapan data

    /**
     * Membersihkan dan memeriksa isian. $lama = baris yang sedang diubah (null untuk baris baru).
     * Hasilnya hanya berisi kolom yang akan ditulis.
     */
    private function siapkan(string $bagian, array $cfg, string $kdKaryawan, array $d, ?array $lama): array
    {
        $d = array_map(fn($v) => is_string($v) && trim($v) === '' ? null : $v, $d);
        $d = $this->bersihkanTeks($d, [], $cfg['teks']);
        $g = $d + ($lama ?? []);

        foreach ($cfg['wajib'] as $kolom => $label) {
            $this->pastikan(isset($g[$kolom]) && $g[$kolom] !== '', "$label wajib diisi");
        }

        foreach ($cfg['maks'] as $kolom => $maks) {
            if (isset($d[$kolom])) {
                $this->pastikan(
                    mb_strlen((string) $d[$kolom], 'UTF-8') <= $maks,
                    ucfirst(str_replace('_', ' ', $kolom)) . " maksimal $maks karakter",
                );
            }
        }

        return match ($bagian) {
            'alamat'     => $this->siapkanAlamat($d, $g, $lama),
            'keluarga'   => $this->siapkanKeluarga($kdKaryawan, $d, $lama),
            'rekening'   => $this->siapkanRekening($d, $lama),
            'pendidikan' => $this->siapkanPendidikan($d, $lama),
            'pengalaman' => $this->siapkanPengalaman($d, $lama),
        };
    }

    private function siapkanAlamat(array $d, array $g, ?array $lama): array
    {
        $this->pastikan(in_array($g['jenis'] ?? null, ['KTP', 'DOMISILI', 'LAINNYA'], true), 'Jenis alamat harus KTP, DOMISILI, atau LAINNYA');

        if ($lama !== null) {
            $this->pastikan(
                !isset($d['jenis']) || $d['jenis'] === $lama['jenis'],
                'Jenis alamat tidak dapat diubah. Tambahkan alamat baru dengan jenis lain',
            );
            unset($d['jenis']);
        }

        foreach (['rt' => 'RT', 'rw' => 'RW'] as $k => $label) {
            if (isset($d[$k])) {
                $this->pastikan(preg_match('/^[0-9]{1,5}$/', $d[$k]) === 1, "$label hanya boleh angka");
            }
        }

        if (isset($d['kode_pos'])) {
            $this->pastikan(preg_match('/^[0-9]{5}$/', $d['kode_pos']) === 1, 'Kode pos harus 5 digit');
        }

        return array_merge($d, $this->olahWilayah($g));
    }

    /**
     * Wilayah selalu ditulis utuh (enam kolom) supaya sesuai constraint basis data:
     * kosong semua, atau provinsi + kabupaten/kota + kecamatan + (desa terpilih ATAU nama desa manual).
     */
    private function olahWilayah(array $g): array
    {
        $isi = fn(string $k): bool => isset($g[$k]) && $g[$k] !== '';

        $terisi = count(array_filter(['kd_provinsi', 'kd_kabupaten_kota', 'kd_kecamatan'], $isi));
        $adaDesa = $isi('mode_desa') || $isi('kd_village') || $isi('nama_desa_manual');

        if ($terisi === 0 && !$adaDesa) {
            return self::KOSONG_WILAYAH;
        }

        $this->pastikan($terisi === 3, 'Provinsi, kabupaten/kota, dan kecamatan harus diisi lengkap');

        $this->pastikan(
            $this->ada('tbl_master_kabupaten_kota', ['kd_kabupaten_kota' => $g['kd_kabupaten_kota'], 'kd_provinsi' => $g['kd_provinsi']]),
            'Kabupaten/kota tidak sesuai dengan provinsi yang dipilih',
        );
        $this->pastikan(
            $this->ada('tbl_master_kecamatan', ['kd_kecamatan' => $g['kd_kecamatan'], 'kd_kabupaten_kota' => $g['kd_kabupaten_kota']]),
            'Kecamatan tidak sesuai dengan kabupaten/kota yang dipilih',
        );

        $mode = $g['mode_desa'] ?? null;
        if (!$isi('mode_desa')) {
            $mode = $isi('kd_village') ? 'PILIH' : ($isi('nama_desa_manual') ? 'MANUAL' : null);
        }

        $this->pastikan(in_array($mode, ['PILIH', 'MANUAL'], true), 'Pilih desa/kelurahan, atau isi nama desa secara manual');

        $hasil = [
            'kd_provinsi'       => $g['kd_provinsi'],
            'kd_kabupaten_kota' => $g['kd_kabupaten_kota'],
            'kd_kecamatan'      => $g['kd_kecamatan'],
            'mode_desa'         => $mode,
        ];

        if ($mode === 'PILIH') {
            $this->pastikan($isi('kd_village'), 'Desa/kelurahan wajib dipilih');
            $this->pastikan(
                $this->ada('tbl_master_village', ['kd_village' => $g['kd_village'], 'kd_kecamatan' => $g['kd_kecamatan']]),
                'Desa/kelurahan tidak sesuai dengan kecamatan yang dipilih',
            );

            return $hasil + ['kd_village' => $g['kd_village'], 'nama_desa_manual' => null];
        }

        $this->pastikan($isi('nama_desa_manual'), 'Nama desa/kelurahan wajib diisi');

        return $hasil + ['kd_village' => null, 'nama_desa_manual' => $g['nama_desa_manual']];
    }

    private function siapkanKeluarga(string $kdKaryawan, array $d, ?array $lama): array
    {
        if (array_key_exists('kd_hubungan', $d)) {
            $this->pastikan(
                $this->ada('master_hubungan_keluarga', ['kd_hubungan' => $d['kd_hubungan'], 'status' => 'AKTIF']),
                'Hubungan keluarga tidak ditemukan atau tidak aktif',
            );
        }

        if (!empty($d['kd_pekerjaan'])) {
            $this->pastikan(
                $this->ada('master_pekerjaan', ['kd_pekerjaan' => $d['kd_pekerjaan'], 'status' => 'AKTIF']),
                'Pekerjaan tidak ditemukan atau tidak aktif',
            );
        }

        if (!empty($d['jenis_kelamin'])) {
            $this->pastikan(in_array($d['jenis_kelamin'], ['L', 'P'], true), 'Jenis kelamin harus L atau P');
        }

        if (!empty($d['tgl_lahir'])) {
            $this->pastikan($this->tanggalValid($d['tgl_lahir']), 'Tanggal lahir tidak valid');
            $this->pastikan($d['tgl_lahir'] <= $this->hariIni(), 'Tanggal lahir tidak boleh di masa depan');
        }

        if (array_key_exists('no_hp', $d) && $d['no_hp'] !== null) {
            $hp = preg_replace('/[^0-9+]/', '', (string) $d['no_hp']);
            $this->pastikan(preg_match('/^\+?[0-9]{8,15}$/', $hp) === 1, 'Nomor HP tidak valid');
            $d['no_hp'] = $hp;
        }

        foreach (['tanggungan', 'kontak_darurat'] as $k) {
            if (array_key_exists($k, $d) && $d[$k] === null) {
                $d[$k] = 'TIDAK';
            }

            if (isset($d[$k])) {
                $this->pastikan(in_array($d[$k], ['YA', 'TIDAK'], true), ucfirst(str_replace('_', ' ', $k)) . ' harus YA atau TIDAK');
            }
        }

        if ($lama === null) {
            $d += ['tanggungan' => 'TIDAK', 'kontak_darurat' => 'TIDAK'];
        }

        $akhir = $d + ($lama ?? []);
        $this->pastikan(
            ($akhir['kontak_darurat'] ?? 'TIDAK') !== 'YA' || !empty($akhir['no_hp']),
            'Kontak darurat wajib memiliki nomor HP',
        );

        if (!empty($d['kd_karyawan_terkait'])) {
            $this->pastikan($d['kd_karyawan_terkait'] !== $kdKaryawan, 'Anggota keluarga tidak boleh diisi dengan karyawan itu sendiri');
            $this->pastikan(
                $this->ada('master_karyawan', ['kd_karyawan' => $d['kd_karyawan_terkait'], 'status' => 'AKTIF']),
                'Karyawan yang dihubungkan tidak ditemukan',
            );
        }

        return $d;
    }

    private function siapkanRekening(array $d, ?array $lama): array
    {
        if (array_key_exists('kd_bank', $d)) {
            $this->pastikan(
                $this->ada('master_bank', ['kd_bank' => $d['kd_bank'], 'status' => 'AKTIF']),
                'Bank tidak ditemukan atau tidak aktif',
            );
        }

        if (isset($d['no_rekening'])) {
            $this->tolakSamaran($d['no_rekening']);

            $digit = preg_replace('/\D/', '', (string) $d['no_rekening']);
            $this->pastikan(strlen($digit) >= 5 && strlen($digit) <= 30, 'Nomor rekening harus 5 sampai 30 digit');
            $d['no_rekening'] = $digit;
        }

        if (array_key_exists('utama', $d) && $d['utama'] === null) {
            $d['utama'] = 'TIDAK';
        }

        if (isset($d['utama'])) {
            $this->pastikan(in_array($d['utama'], ['YA', 'TIDAK'], true), 'Rekening utama harus YA atau TIDAK');
        }

        if ($lama === null) {
            $d += ['utama' => 'TIDAK'];
        }

        return $d;
    }

    private function siapkanPendidikan(array $d, ?array $lama): array
    {
        if (array_key_exists('kd_jenjang', $d)) {
            $this->pastikan(
                $this->ada('master_jenjang_pendidikan', ['kd_jenjang' => $d['kd_jenjang'], 'status' => 'AKTIF']),
                'Jenjang pendidikan tidak ditemukan atau tidak aktif',
            );
        }

        $tahunMaks = (int) substr($this->hariIni(), 0, 4) + 1;

        foreach (['tahun_masuk' => 'Tahun masuk', 'tahun_lulus' => 'Tahun lulus'] as $k => $label) {
            if (isset($d[$k])) {
                $this->pastikan(
                    preg_match('/^[0-9]{4}$/', (string) $d[$k]) === 1 && (int) $d[$k] >= 1950 && (int) $d[$k] <= $tahunMaks,
                    "$label tidak valid",
                );
                $d[$k] = (int) $d[$k];
            }
        }

        $akhir = $d + ($lama ?? []);
        if (isset($akhir['tahun_masuk'], $akhir['tahun_lulus'])) {
            $this->pastikan((int) $akhir['tahun_lulus'] >= (int) $akhir['tahun_masuk'], 'Tahun lulus tidak boleh sebelum tahun masuk');
        }

        return $d;
    }

    private function siapkanPengalaman(array $d, ?array $lama): array
    {
        foreach (['tgl_mulai' => 'Tanggal mulai', 'tgl_selesai' => 'Tanggal selesai'] as $k => $label) {
            if (isset($d[$k])) {
                $this->pastikan($this->tanggalValid($d[$k]), "$label tidak valid");
                $this->pastikan($d[$k] <= $this->hariIni(), "$label tidak boleh di masa depan");
            }
        }

        $akhir = $d + ($lama ?? []);

        if (!empty($akhir['tgl_selesai'])) {
            $this->pastikan(!empty($akhir['tgl_mulai']), 'Tanggal mulai wajib diisi bila tanggal selesai diisi');
            $this->pastikan($akhir['tgl_selesai'] >= $akhir['tgl_mulai'], 'Tanggal selesai tidak boleh sebelum tanggal mulai');
        }

        return $d;
    }


    /** Kunci pembanding untuk mendeteksi data ganda. null = bagian ini tidak diperiksa. */
    private function kunciGanda(string $bagian, array $g): ?string
    {
        $n = fn($v) => $v === null ? '' : mb_strtolower(trim((string) $v), 'UTF-8');

        return match ($bagian) {
            'keluarga'   => implode('|', [$g['kd_hubungan'] ?? '', $n($g['nama'] ?? null), $n($g['tgl_lahir'] ?? null)]),
            'pendidikan' => implode('|', [$g['kd_jenjang'] ?? '', $n($g['nama_institusi'] ?? null), $n($g['jurusan'] ?? null)]),
            'pengalaman' => implode('|', [$n($g['nama_perusahaan'] ?? null), $n($g['jabatan'] ?? null), $n($g['tgl_mulai'] ?? null)]),
            'rekening'   => ($g['kd_bank'] ?? '') . '|' . preg_replace('/\D/', '', (string) ($g['no_rekening'] ?? '')),
            default      => null,
        };
    }

    private function pastikanTidakGanda(string $bagian, array $cfg, string $kd, array $g, ?string $kecualiPk): void
    {
        $kunci = $this->kunciGanda($bagian, $g);

        if ($kunci === null) {
            return;
        }

        $baris = $cfg['model']::where('kd_karyawan', $kd)
            ->where('status', 'AKTIF')
            ->when($kecualiPk, fn($q) => $q->where($cfg['pk'], '!=', $kecualiPk))
            ->get();

        foreach ($baris as $b) {
            $this->pastikan(
                $this->kunciGanda($bagian, $b->only($cfg['kolom'])) !== $kunci,
                $cfg['nama'] . ' yang sama sudah tercatat untuk karyawan ini',
            );
        }
    }

    private function snapshot(array $cfg, array $nilai): array
    {
        if (array_key_exists('no_rekening', $nilai) && $nilai['no_rekening'] !== null) {
            $nilai['no_rekening'] = $this->samarkan((string) $nilai['no_rekening']);
        }

        return $nilai;
    }

    public function prosesTambah(string $bagian, string $kd, array $d, $actor): array
    {
        $cfg = $this->konfig($bagian);
        $this->ambilKaryawanTerkunci($kd);

        $d = $this->siapkan($bagian, $cfg, $kd, Arr::only($d, $cfg['kolom']), null);
        $this->pastikanTidakGanda($bagian, $cfg, $kd, $d, null);

        if ($bagian === 'alamat') {
            $this->pastikan(
                !KaryawanAlamat::where('kd_karyawan', $kd)->where('jenis', $d['jenis'])->where('status', 'AKTIF')->exists(),
                "Alamat {$d['jenis']} sudah ada. Ubah alamat yang ada, atau hapus dulu bila ingin menggantinya",
            );
        }

        $dialihkan = [];

        if ($bagian === 'rekening') {
            $aktif = KaryawanRekening::where('kd_karyawan', $kd)->where('status', 'AKTIF')->lockForUpdate()->get();

            if ($aktif->isEmpty()) {
                $d['utama'] = 'YA';   // rekening pertama otomatis menjadi utama
            } elseif ($d['utama'] === 'YA') {
                $dialihkan = $this->alihkanUtama($aktif);
            }
        }

        $kdBaris = $this->nextCode($cfg['model'], $cfg['pk'], $cfg['prefix']);

        $cfg['model']::create(
            [$cfg['pk'] => $kdBaris, 'kd_karyawan' => $kd] + $d + ['status' => 'AKTIF'] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields(),
        );

        $baru = $this->snapshot($cfg, $d) + ($dialihkan ? ['utama_dialihkan_dari' => $dialihkan] : []);

        $this->catatRiwayatKaryawan($kd, $cfg['riwayat'], $cfg['bagian'], $kdBaris, null, $baru, $this->hariIni(), null, $actor);

        return [$cfg['pk'] => $kdBaris];
    }

    public function prosesUbah(string $bagian, string $kdBaris, array $d, $actor): array
    {
        $cfg   = $this->konfig($bagian);
        $baris = $cfg['model']::lockForUpdate()->find($kdBaris);

        $this->pastikan($baris && $baris->status === 'AKTIF', $cfg['nama'] . ' tidak ditemukan', 404);

        $kd = $baris->kd_karyawan;
        $this->ambilKaryawanTerkunci($kd);

        $d = Arr::only($d, $cfg['kolom']);
        $this->pastikan($d !== [], 'Tidak ada data yang diubah');

        $lama = $baris->only($cfg['kolom']);   // cast model sudah menerapkan dekripsi
        $d    = $this->siapkan($bagian, $cfg, $kd, $d, $lama);

        $selisih = $this->selisihNilai($lama, $d + $lama, $cfg['kolom']);
        $this->pastikan($selisih !== null, 'Tidak ada perubahan data');

        $this->pastikanTidakGanda($bagian, $cfg, $kd, $d + $lama, $kdBaris);

        $dialihkan = [];

        if ($bagian === 'rekening' && isset($d['utama']) && $d['utama'] !== $lama['utama']) {
            $this->pastikan(
                $d['utama'] === 'YA',
                'Rekening utama tidak dapat dilepas. Jadikan rekening lain sebagai utama',
            );

            $lain      = KaryawanRekening::where('kd_karyawan', $kd)->where('status', 'AKTIF')
                ->where('kd_rekening', '!=', $kdBaris)->lockForUpdate()->get();
            $dialihkan = $this->alihkanUtama($lain);
        }

        $baris->update($d);

        $baru = $this->snapshot($cfg, $selisih[1]) + ($dialihkan ? ['utama_dialihkan_dari' => $dialihkan] : []);

        $this->catatRiwayatKaryawan($kd, $cfg['riwayat'], $cfg['bagian'], $kdBaris, $this->snapshot($cfg, $selisih[0]), $baru, $this->hariIni(), null, $actor);

        return [$cfg['pk'] => $kdBaris];
    }

    public function prosesNonaktifkan(string $bagian, string $kdBaris, ?string $alasan, $actor): array
    {
        $cfg   = $this->konfig($bagian);
        $baris = $cfg['model']::lockForUpdate()->find($kdBaris);

        $this->pastikan($baris && $baris->status === 'AKTIF', $cfg['nama'] . ' tidak ditemukan', 404);

        $kd = $baris->kd_karyawan;
        $this->ambilKaryawanTerkunci($kd);

        $alasan = $this->bersihkanTeks(['a' => $alasan], [], ['a'])['a'];

        if ($alasan !== null) {
            $this->pastikan(mb_strlen($alasan, 'UTF-8') <= 500, 'Alasan maksimal 500 karakter');
        }

        if ($bagian === 'rekening' && $baris->utama === 'YA') {
            $this->pastikan(
                !KaryawanRekening::where('kd_karyawan', $kd)->where('status', 'AKTIF')->where('kd_rekening', '!=', $kdBaris)->exists(),
                'Ini rekening utama. Jadikan rekening lain sebagai utama sebelum menghapusnya',
            );
        }

        $lama = $this->snapshot($cfg, $baris->only($cfg['kolom']));

        $baris->update(['status' => 'TIDAK']);

        $this->catatRiwayatKaryawan($kd, $cfg['riwayat'], $cfg['bagian'], $kdBaris, $lama + ['status' => 'AKTIF'], ['status' => 'TIDAK'], $this->hariIni(), $alasan, $actor);

        return [$cfg['pk'] => $kdBaris];
    }

    private function alihkanUtama($rekening): array
    {
        $kode = [];

        foreach ($rekening as $r) {
            if ($r->utama === 'YA') {
                $r->update(['utama' => 'TIDAK']);
                $kode[] = $r->kd_rekening;
            }
        }

        return $kode;
    }


    public function tambah(string $bagian, string $kd, array $d, $actor): array
    {
        return $this->transaksi('tambah' . ucfirst($bagian), fn() => [
            'message' => $this->konfig($bagian)['nama'] . ' berhasil ditambahkan',
            'data'    => $this->prosesTambah($bagian, $kd, $d, $actor),
        ]);
    }

    public function ubah(string $bagian, string $kdBaris, array $d, $actor): array
    {
        return $this->transaksi('ubah' . ucfirst($bagian), fn() => [
            'message' => $this->konfig($bagian)['nama'] . ' berhasil diubah',
            'data'    => $this->prosesUbah($bagian, $kdBaris, $d, $actor),
        ]);
    }

    public function nonaktifkan(string $bagian, string $kdBaris, ?string $alasan, $actor): array
    {
        return $this->transaksi('hapus' . ucfirst($bagian), fn() => [
            'message' => $this->konfig($bagian)['nama'] . ' berhasil dihapus',
            'data'    => $this->prosesNonaktifkan($bagian, $kdBaris, $alasan, $actor),
        ]);
    }

    /** @return array<int,array<string,mixed>>|null null bila karyawan tidak ada */
    public function daftar(string $bagian, string $kd, bool $semua = false): ?array
    {
        $cfg = $this->konfig($bagian);

        if (!MasterKaryawan::where('kd_karyawan', $kd)->exists()) {
            return null;
        }

        $relasi = match ($bagian) {
            'keluarga'   => ['hubungan:kd_hubungan,nama', 'pekerjaan:kd_pekerjaan,nama', 'karyawanTerkait:kd_karyawan,nama_lengkap'],
            'rekening'   => ['bank:kd_bank,nama'],
            'pendidikan' => ['jenjang:kd_jenjang,nama'],
            default      => [],
        };

        $baris = $cfg['model']::with($relasi)
            ->where('kd_karyawan', $kd)
            ->when(!$semua, fn($q) => $q->where('status', 'AKTIF'))
            ->orderBy($cfg['pk'])
            ->get();

        $nama = $bagian === 'alamat' ? $this->namaWilayah($baris) : [];

        return $baris->map(function ($b) use ($bagian, $cfg, $nama) {
            $a = $b->only(array_merge([$cfg['pk'], 'status'], $cfg['kolom']));

            switch ($bagian) {
                case 'alamat':
                    $a['provinsi_nama']       = $nama['provinsi'][$b->kd_provinsi] ?? null;
                    $a['kabupaten_kota_nama'] = $nama['kota'][$b->kd_kabupaten_kota] ?? null;
                    $a['kecamatan_nama']      = $nama['kecamatan'][$b->kd_kecamatan] ?? null;
                    $a['desa_nama']           = $b->mode_desa === 'PILIH' ? ($nama['desa'][$b->kd_village] ?? null) : $b->nama_desa_manual;
                    break;
                case 'keluarga':
                    $a['hubungan_nama']          = $b->hubungan?->nama;
                    $a['pekerjaan_nama']         = $b->pekerjaan?->nama;
                    $a['karyawan_terkait_nama']  = $b->karyawanTerkait?->nama_lengkap;
                    break;
                case 'rekening':
                    $a['no_rekening_samar'] = $this->samarkan((string) $b->no_rekening);
                    $a['bank_nama']         = $b->bank?->nama;
                    unset($a['no_rekening']);
                    break;
                case 'pendidikan':
                    $a['jenjang_nama'] = $b->jenjang?->nama;
                    break;
            }

            return $a;
        })->values()->all();
    }

    /** @return array{provinsi:array,kota:array,kecamatan:array,desa:array} kode => nama */
    private function namaWilayah($baris): array
    {
        $ambil = fn(string $tabel, string $kunci, string $nama, string $kolom) => DB::table($tabel)
            ->whereIn($kunci, $baris->pluck($kolom)->filter()->unique()->values()->all())
            ->pluck($nama, $kunci)
            ->all();

        return [
            'provinsi'  => $ambil('tbl_master_provinsi', 'kd_provinsi', 'nama_provinsi', 'kd_provinsi'),
            'kota'      => $ambil('tbl_master_kabupaten_kota', 'kd_kabupaten_kota', 'nama_kabupaten_kota', 'kd_kabupaten_kota'),
            'kecamatan' => $ambil('tbl_master_kecamatan', 'kd_kecamatan', 'nama_kecamatan', 'kd_kecamatan'),
            'desa'      => $ambil('tbl_master_village', 'kd_village', 'nama_village', 'kd_village'),
        ];
    }

    public function opsi(): array
    {
        return [
            'hubungan' => DB::table('master_hubungan_keluarga')->where('status', 'AKTIF')->orderBy('nama')->get(['kd_hubungan', 'kode', 'nama']),
            'pekerjaan' => DB::table('master_pekerjaan')->where('status', 'AKTIF')->orderByRaw("CASE WHEN kode = 'LAINNYA' THEN 1 ELSE 0 END")->orderBy('nama')->get(['kd_pekerjaan', 'kode', 'nama']),
            'jenjang'  => DB::table('master_jenjang_pendidikan')->where('status', 'AKTIF')->orderBy('urutan')->get(['kd_jenjang', 'kode', 'nama']),
            'bank'     => DB::table('master_bank')->where('status', 'AKTIF')->orderBy('nama')->get(['kd_bank', 'kode', 'nama']),
        ];
    }

    public function opsiWilayah(string $level, ?string $induk)
    {
        $cfg = self::WILAYAH[$level];
        $q   = DB::table($cfg['table']);

        // Kabupaten/kota boleh diminta tanpa provinsi (dipakai untuk pilihan tempat lahir)
        if ($cfg['parent'] && !($level === 'kota' && ($induk === null || $induk === ''))) {
            $q->where($cfg['parent'], $induk);
        }

        return $q->orderBy($cfg['nama'])->get([$cfg['key'] . ' as id', $cfg['nama'] . ' as nama']);
    }
}
