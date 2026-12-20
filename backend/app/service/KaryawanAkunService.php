<?php

namespace App\Service;

use App\Models\KaryawanStatusKerja;
use App\Models\MasterKaryawan;
use App\Models\tbl_user;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;

class KaryawanAkunService
{
    use GeneratesAuditData, RunsInTransaction, BantuanKaryawan, PeriodeKaryawan;

    /**
     * Dipanggil di dalam transaksi service lain, SETELAH salinan karyawan disinkronkan.
     * Hanya bertindak bila status kerja berlaku hari ini adalah KELUAR; bila tanggal keluar
     * masih besok, tugas harian yang akan menonaktifkannya.
     *
     * @return string[] peringatan
     */
    public function prosesNonaktifkanBilaKeluar(string $kdKaryawan, $actor): array
    {
        $k = MasterKaryawan::find($kdKaryawan);

        if (!$k || !$k->kd_user || $k->status_kerja !== 'KELUAR') {
            return [];
        }

        $user = tbl_user::where('kd_user', $k->kd_user)->lockForUpdate()->first();

        if (!$user || $user->status_user !== 'ACTIVE') {
            return [];
        }

        if ((int) $user->level_user_id === 1) {
            return ['Akun yang terhubung adalah super admin sehingga tidak dinonaktifkan otomatis'];
        }

        $user->update(['status_user' => 'INACTIVE']);
        $user->tokens()->delete(); // sesi berakhir saat itu juga

        $tglKeluar = KaryawanStatusKerja::where('kd_status_kerja', $k->kd_status_kerja_berlaku)->value('tgl_mulai')
            ?? $this->hariIni();

        $this->catatRiwayatKaryawan(
            $kdKaryawan,
            'AKUN_DIPUTUS',
            'AKUN',
            $user->kd_user,
            ['status_user' => 'ACTIVE'],
            ['status_user' => 'INACTIVE'],
            $tglKeluar,
            'Karyawan keluar',
            $actor,
        );

        return [];
    }

    /**
     * Untuk tugas harian: menonaktifkan akun karyawan yang tanggal keluarnya sudah tiba.
     * Panggil SETELAH KaryawanSinkronService::sinkronSemua().
     *
     * @return array{dinonaktifkan:int, gagal:array<string,string>}
     */
    public function nonaktifkanSemua(): array
    {
        $sistem = (object) ['user_name' => 'SISTEM'];
        $hasil  = ['dinonaktifkan' => 0, 'gagal' => []];

        $daftar = MasterKaryawan::query()
            ->where('status_kerja', 'KELUAR')
            ->whereNotNull('kd_user')
            ->whereIn('kd_user', tbl_user::where('status_user', 'ACTIVE')->select('kd_user'))
            ->pluck('kd_karyawan');

        foreach ($daftar as $kd) {
            try {
                \Illuminate\Support\Facades\DB::transaction(function () use ($kd, $sistem, &$hasil) {
                    if ($this->prosesNonaktifkanBilaKeluar($kd, $sistem) === []) {
                        $hasil['dinonaktifkan']++;
                    }
                });
            } catch (\Throwable $e) {
                $hasil['gagal'][$kd] = $e->getMessage();
            }
        }

        return $hasil;
    }
}
