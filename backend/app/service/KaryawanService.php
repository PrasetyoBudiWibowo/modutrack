<?php

namespace App\Service;

use App\Models\KaryawanIdentitas;
use App\Models\KaryawanProfil;
use App\Models\MasterKaryawan;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;
use Illuminate\Support\Arr;

class KaryawanService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanKaryawan, PeriodeKaryawan;

    private const PESAN_UNIK = [
        'master_karyawan_nomor_induk_unique'    => 'Nomor induk sudah dipakai',
        'karyawan_identitas_no_ktp_hash_unique' => 'Nomor KTP sudah terdaftar pada karyawan lain',
    ];

    private const KOLOM_UMUM = ['nomor_induk', 'nama_lengkap', 'nama_panggilan', 'gelar_depan', 'gelar_belakang', 'no_hp', 'tgl_masuk_pertama', 'keterangan'];

    private const KOLOM_PROFIL = ['jenis_kelamin', 'tempat_lahir', 'tgl_lahir', 'agama', 'status_pernikahan', 'golongan_darah', 'kewarganegaraan', 'email_pribadi'];

    private const KOLOM_IDENTITAS = ['no_ktp', 'no_kk', 'no_npwp', 'no_bpjs_kesehatan', 'no_bpjs_ketenagakerjaan', 'no_paspor', 'masa_berlaku_paspor'];

    private function bersihkan(array $d): array
    {
        $d = $this->bersihkanTeks(
            $d,
            ['nama_lengkap', 'nama_panggilan', 'gelar_depan', 'gelar_belakang', 'keterangan', 'tempat_lahir', 'agama', 'status_pernikahan', 'kewarganegaraan', 'email_pribadi', 'no_paspor'],
            ['nomor_induk', 'golongan_darah'],
        );

        if (array_key_exists('no_hp', $d)) {
            $hp = preg_replace('/[^0-9+]/', '', (string) $d['no_hp']);
            $d['no_hp'] = $hp === '' ? null : $hp;
        }

        if (isset($d['no_paspor'])) {
            $d['no_paspor'] = mb_strtoupper($d['no_paspor'], 'UTF-8');
        }

        return $d;
    }

    private function validasiUmum(array $d, bool $wajib): void
    {
        if ($wajib || array_key_exists('nomor_induk', $d)) {
            $this->pastikan(!empty($d['nomor_induk']), 'Nomor induk wajib diisi');
            $this->pastikan(strlen($d['nomor_induk']) <= 40, 'Nomor induk maksimal 40 karakter');
            $this->pastikan(
                preg_match('/^[A-Za-z0-9._\/-]+$/', $d['nomor_induk']) === 1,
                'Nomor induk hanya boleh huruf, angka, titik, garis miring, dan strip',
            );
        }

        if ($wajib || array_key_exists('nama_lengkap', $d)) {
            $this->pastikan(!empty($d['nama_lengkap']), 'Nama lengkap wajib diisi');
            $this->pastikan(mb_strlen($d['nama_lengkap']) <= 150, 'Nama lengkap maksimal 150 karakter');
        }

        if (!empty($d['no_hp'])) {
            $this->pastikan(preg_match('/^\+?[0-9]{8,15}$/', $d['no_hp']) === 1, 'Nomor HP tidak valid');
        }

        if (!empty($d['tgl_masuk_pertama'])) {
            $this->pastikan($this->tanggalValid($d['tgl_masuk_pertama']), 'Tanggal masuk pertama tidak valid');
        }
    }

    private function validasiProfil(array $d): void
    {
        if (!empty($d['jenis_kelamin'])) {
            $this->pastikan(in_array($d['jenis_kelamin'], ['L', 'P'], true), 'Jenis kelamin harus L atau P');
        }

        if (!empty($d['golongan_darah'])) {
            $this->pastikan(in_array($d['golongan_darah'], ['A', 'B', 'AB', 'O'], true), 'Golongan darah harus A, B, AB, atau O');
        }

        if (!empty($d['tgl_lahir'])) {
            $this->pastikan($this->tanggalValid($d['tgl_lahir']), 'Tanggal lahir tidak valid');
            $this->pastikan($d['tgl_lahir'] <= $this->hariIni(), 'Tanggal lahir tidak boleh di masa depan');
        }

        if (!empty($d['email_pribadi'])) {
            $this->pastikan(filter_var($d['email_pribadi'], FILTER_VALIDATE_EMAIL) !== false, 'Email pribadi tidak valid');
        }
    }

    private function angka(?string $nilai, array $panjang, string $pesan): ?string
    {
        $digit = preg_replace('/\D/', '', (string) $nilai);

        if ($digit === '') {
            return null;
        }

        $this->pastikan(in_array(strlen($digit), $panjang, true), $pesan);

        return $digit;
    }

    private function hashKtp(string $ktp): string
    {
        return hash_hmac('sha256', $ktp, (string) config('app.key'));
    }

    private function olahIdentitas(array $d): array
    {
        $o = [];

        $ktp = $this->angka($d['no_ktp'] ?? null, [16], 'Nomor KTP harus 16 digit');
        if ($ktp !== null) {
            $o['no_ktp']      = $ktp;
            $o['no_ktp_hash'] = $this->hashKtp($ktp);
        }

        $kk = $this->angka($d['no_kk'] ?? null, [16], 'Nomor KK harus 16 digit');
        if ($kk !== null) {
            $o['no_kk'] = $kk;
        }

        $npwp = $this->angka($d['no_npwp'] ?? null, [15, 16], 'NPWP harus 15 atau 16 digit');
        if ($npwp !== null) {
            $o['no_npwp'] = $npwp;
        }

        foreach (['no_bpjs_kesehatan' => 'BPJS Kesehatan', 'no_bpjs_ketenagakerjaan' => 'BPJS Ketenagakerjaan'] as $kolom => $nama) {
            $v = preg_replace('/\D/', '', (string) ($d[$kolom] ?? ''));
            if ($v !== '') {
                $this->pastikan(strlen($v) >= 8 && strlen($v) <= 20, "Nomor $nama tidak valid");
                $o[$kolom] = $v;
            }
        }

        if (!empty($d['no_paspor'])) {
            $this->pastikan(preg_match('/^[A-Z0-9]{6,12}$/', $d['no_paspor']) === 1, 'Nomor paspor tidak valid');
            $o['no_paspor'] = $d['no_paspor'];
        }

        if (!empty($d['masa_berlaku_paspor'])) {
            $this->pastikan($this->tanggalValid($d['masa_berlaku_paspor']), 'Masa berlaku paspor tidak valid');
            $o['masa_berlaku_paspor'] = $d['masa_berlaku_paspor'];
        }

        return $o;
    }

    public function buat(array $d, $actor): array
    {
        return $this->transaksi('buatKaryawan', function () use ($d, $actor) {
            $d = $this->bersihkan($d);

            $this->validasiUmum($d, true);
            $this->validasiProfil($d);
            $identitas = $this->olahIdentitas($d);

            $this->pastikan(
                !MasterKaryawan::whereRaw('LOWER(nomor_induk) = ?', [strtolower($d['nomor_induk'])])->exists(),
                'Nomor induk sudah dipakai',
            );

            if (isset($identitas['no_ktp_hash'])) {
                $this->pastikan(
                    !KaryawanIdentitas::where('no_ktp_hash', $identitas['no_ktp_hash'])->exists(),
                    'Nomor KTP sudah terdaftar pada karyawan lain',
                );
            }

            $kd    = $this->nextCode(MasterKaryawan::class, 'kd_karyawan', 'KRY');
            $audit = $this->auditFieldsBaru($actor->user_name) + $this->deviceFields();

            $umum = Arr::only($d, self::KOLOM_UMUM);

            MasterKaryawan::create(['kd_karyawan' => $kd] + $umum + ['status' => 'AKTIF'] + $audit);

            $profil = array_filter(Arr::only($d, self::KOLOM_PROFIL), fn($v) => $v !== null && $v !== '');
            if ($profil) {
                KaryawanProfil::create(['kd_karyawan' => $kd] + $profil + $audit);
            }

            if ($identitas) {
                KaryawanIdentitas::create(['kd_karyawan' => $kd] + $identitas + $audit);
            }

            $this->catatRiwayatKaryawan(
                $kd,
                'DIBUAT',
                'KARYAWAN',
                $kd,
                null,
                $umum + $profil + array_map(fn($v) => is_string($v) ? $this->samarkan($v) : $v, Arr::except($identitas, ['no_ktp_hash', 'masa_berlaku_paspor'])),
                $this->hariIni(),
                null,
                $actor,
            );

            return [
                'message' => 'Karyawan berhasil dibuat',
                'data'    => ['kd_karyawan' => $kd],
            ];
        }, self::PESAN_UNIK);
    }

    public function ubahDataUmum(string $kd, array $d, $actor): array
    {
        return $this->transaksi('ubahDataUmumKaryawan', function () use ($kd, $d, $actor) {
            $karyawan = $this->ambilKaryawanTerkunci($kd);

            $d = Arr::only($this->bersihkan($d), self::KOLOM_UMUM);
            $this->pastikan($d !== [], 'Tidak ada data yang diubah');
            $this->validasiUmum($d, false);

            if (isset($d['nomor_induk'])) {
                $this->pastikan(
                    !MasterKaryawan::whereRaw('LOWER(nomor_induk) = ?', [strtolower($d['nomor_induk'])])
                        ->where('kd_karyawan', '!=', $kd)
                        ->exists(),
                    'Nomor induk sudah dipakai',
                );
            }

            $lama    = Arr::only($karyawan->getAttributes(), self::KOLOM_UMUM);
            $selisih = $this->selisihNilai($lama, $d + $lama, self::KOLOM_UMUM);
            $this->pastikan($selisih !== null, 'Tidak ada perubahan data');

            $karyawan->update($d);

            $this->catatRiwayatKaryawan($kd, 'UBAH_DATA_UMUM', 'KARYAWAN', $kd, $selisih[0], $selisih[1], $this->hariIni(), null, $actor);

            return ['message' => 'Data karyawan berhasil diubah', 'data' => ['kd_karyawan' => $kd]];
        }, self::PESAN_UNIK);
    }
}
