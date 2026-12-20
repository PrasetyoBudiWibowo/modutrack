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

/**
 * Profil pribadi dan identitas (KTP, KK, NPWP, BPJS, paspor) satu karyawan.
 * Keduanya relasi 1:1, jadi "simpan" berarti membuat barisnya bila belum ada.
 * Nomor identitas tidak pernah dikirim utuh ke tampilan: hanya versi disamarkan.
 */
class KaryawanProfilService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanKaryawan, PeriodeKaryawan, DataPribadiKaryawan;

    private const PESAN_UNIK = [
        'karyawan_identitas_no_ktp_hash_unique' => 'Nomor KTP sudah terdaftar pada karyawan lain',
    ];

    /** Kolom kosong ('') dianggap null. */
    private function kosongkan(array $d): array
    {
        return array_map(fn($v) => is_string($v) && trim($v) === '' ? null : $v, $d);
    }


    /** @return array<string,mixed>|null null bila karyawan tidak ada */
    public function ambilProfil(string $kd): ?array
    {
        if (!MasterKaryawan::where('kd_karyawan', $kd)->exists()) {
            return null;
        }

        $profil = KaryawanProfil::find($kd);

        return $profil
            ? Arr::only($profil->getAttributes(), $this->kolomProfil())
            : array_fill_keys($this->kolomProfil(), null);
    }

    public function ambilIdentitas(string $kd): ?array
    {
        if (!MasterKaryawan::where('kd_karyawan', $kd)->exists()) {
            return null;
        }

        $identitas = KaryawanIdentitas::find($kd);
        $hasil     = [];

        foreach ($this->kolomIdentitasRahasia() as $k) {
            $nilai     = $identitas?->{$k};
            $hasil[$k] = $nilai === null || $nilai === '' ? null : $this->samarkan((string) $nilai);
        }

        $hasil['masa_berlaku_paspor'] = $identitas?->masa_berlaku_paspor;

        return $hasil;
    }

    public function prosesProfil(string $kd, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kd);

        $d = Arr::only($this->bersihkanProfilIdentitas($this->kosongkan($d)), $this->kolomProfil());
        $this->pastikan($d !== [], 'Tidak ada data yang diubah');
        $this->validasiProfil($d);

        $profil = KaryawanProfil::lockForUpdate()->find($kd);
        $lama   = $profil
            ? Arr::only($profil->getAttributes(), $this->kolomProfil())
            : array_fill_keys($this->kolomProfil(), null);

        $selisih = $this->selisihNilai($lama, $d + $lama, $this->kolomProfil());
        $this->pastikan($selisih !== null, 'Tidak ada perubahan data');

        if ($profil) {
            $profil->update($d);
        } else {
            KaryawanProfil::create(['kd_karyawan' => $kd] + $d + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());
        }

        $this->catatRiwayatKaryawan($kd, 'UBAH_PROFIL', 'PROFIL', $kd, $selisih[0], $selisih[1], $this->hariIni(), null, $actor);

        return ['kd_karyawan' => $kd];
    }

    public function prosesIdentitas(string $kd, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kd);

        $d = Arr::only($this->bersihkanProfilIdentitas($this->kosongkan($d)), $this->kolomIdentitas());
        $this->pastikan($d !== [], 'Tidak ada data yang diubah');

        $o = $this->olahIdentitas($d, true);
        $this->pastikan($o !== [], 'Tidak ada data yang diubah');

        if (!empty($o['no_ktp_hash'])) {
            $this->pastikan(
                !KaryawanIdentitas::where('no_ktp_hash', $o['no_ktp_hash'])->where('kd_karyawan', '!=', $kd)->exists(),
                'Nomor KTP sudah terdaftar pada karyawan lain',
            );
        }

        $identitas = KaryawanIdentitas::lockForUpdate()->find($kd);
        $lama      = $identitas
            ? $identitas->only($this->kolomIdentitas())
            : array_fill_keys($this->kolomIdentitas(), null);

        $baru    = Arr::except($o, ['no_ktp_hash']);
        $selisih = $this->selisihNilai($lama, $baru + $lama, $this->kolomIdentitas());
        $this->pastikan($selisih !== null, 'Tidak ada perubahan data');

        if ($identitas) {
            $identitas->update($o);
        } else {
            KaryawanIdentitas::create(['kd_karyawan' => $kd] + $o + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());
        }

        $this->catatRiwayatKaryawan(
            $kd,
            'UBAH_IDENTITAS',
            'IDENTITAS',
            $kd,
            $this->samarkanIdentitas($selisih[0]),
            $this->samarkanIdentitas($selisih[1]),
            $this->hariIni(),
            null,
            $actor,
        );

        return ['kd_karyawan' => $kd];
    }

    public function ubahProfil(string $kd, array $d, $actor): array
    {
        return $this->transaksi('ubahProfilKaryawan', fn() => [
            'message' => 'Profil karyawan berhasil disimpan',
            'data'    => $this->prosesProfil($kd, $d, $actor),
        ]);
    }

    public function ubahIdentitas(string $kd, array $d, $actor): array
    {
        return $this->transaksi('ubahIdentitasKaryawan', fn() => [
            'message' => 'Identitas karyawan berhasil disimpan',
            'data'    => $this->prosesIdentitas($kd, $d, $actor),
        ], self::PESAN_UNIK);
    }
}