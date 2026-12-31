<?php

namespace App\Service;

use App\Models\KaryawanIdentitas;
use App\Models\KaryawanProfil;
use App\Models\MasterKaryawan;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\DataPribadiKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;
use Illuminate\Support\Arr;

class KaryawanService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanKaryawan, PeriodeKaryawan, DataPribadiKaryawan;

    private const PESAN_UNIK = [
        'master_karyawan_nomor_induk_unique'    => 'Nomor induk sudah dipakai',
        'karyawan_identitas_no_ktp_hash_unique' => 'Nomor KTP sudah terdaftar pada karyawan lain',
    ];

    private const KOLOM_UMUM = ['nomor_induk', 'nama_lengkap', 'nama_panggilan', 'gelar_depan', 'gelar_belakang', 'no_hp', 'tgl_masuk_pertama', 'keterangan'];

    private function bersihkan(array $d): array
    {
        $d = $this->bersihkanTeks(
            $d,
            ['gelar_depan', 'gelar_belakang'],
            ['nomor_induk', 'nama_lengkap', 'nama_panggilan', 'keterangan'],
        );

        $asli = trim((string) $d['no_hp']);
        $this->pastikan(!preg_match('/\p{L}/u', $asli), 'Nomor HP hanya boleh berisi angka');
        $hp = preg_replace('/[^0-9+]/', '', $asli);
        $this->pastikan($asli === '' || $hp !== '', 'Nomor HP tidak valid');
        $d['no_hp'] = $hp === '' ? null : $hp;

        return $this->bersihkanProfilIdentitas($d);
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

            $profil = array_filter(Arr::only($d, $this->kolomProfil()), fn($v) => $v !== null && $v !== '');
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
                $umum + $profil + $this->samarkanIdentitas(Arr::except($identitas, ['no_ktp_hash', 'masa_berlaku_paspor'])),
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

            $lama = Arr::only($karyawan->getAttributes(), self::KOLOM_UMUM);
            $selisih = $this->selisihNilai($lama, $d + $lama, self::KOLOM_UMUM);
            $this->pastikan($selisih !== null, 'Tidak ada perubahan data');

            $karyawan->update($d);

            $this->catatRiwayatKaryawan($kd, 'UBAH_DATA_UMUM', 'KARYAWAN', $kd, $selisih[0], $selisih[1], $this->hariIni(), null, $actor);

            return ['message' => 'Data karyawan berhasil diubah', 'data' => ['kd_karyawan' => $kd]];
        }, self::PESAN_UNIK);
    }
}
