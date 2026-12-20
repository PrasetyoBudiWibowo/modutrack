<?php

namespace App\Service;

use App\Service\Concerns\PeriodeKaryawan;
use Illuminate\Support\Facades\DB;

class PengaturanHrdService
{
    use PeriodeKaryawan;

    public const JAM_BAWAAN = '00:10';

    public const DRAFT_HARI_BAWAAN = 30;

    public function ambil(string $kunci, ?string $bawaan = null): ?string
    {
        return DB::table('pengaturan_hrd')->where('kunci', $kunci)->value('nilai') ?? $bawaan;
    }

    public function sinkronKaryawanAktif(): bool
    {
        return $this->ambil('sinkron_karyawan_aktif', 'YA') === 'YA';
    }


    public function jamSinkronKaryawan(): string
    {
        $jam = (string) $this->ambil('sinkron_karyawan_jam', self::JAM_BAWAAN);

        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam) === 1 ? $jam : self::JAM_BAWAAN;
    }


    public function draftKaryawanRetensiHari(): int
    {
        $nilai = (string) $this->ambil('draft_karyawan_retensi_hari', (string) self::DRAFT_HARI_BAWAAN);

        return ctype_digit($nilai) && (int) $nilai >= 1 && (int) $nilai <= 365
            ? (int) $nilai
            : self::DRAFT_HARI_BAWAAN;
    }


    public function waktunyaSinkronKaryawan(): bool
    {
        try {
            if (!$this->sinkronKaryawanAktif()) {
                return false;
            }

            if (now('Asia/Jakarta')->format('H:i') < $this->jamSinkronKaryawan()) {
                return false;
            }

            return $this->ambil('sinkron_karyawan_terakhir') !== $this->hariIni();
        } catch (\Throwable) {
            return false; // basis data belum siap (mis. saat migrasi): jangan menjalankan apa pun
        }
    }

    public function catatSinkronKaryawanSelesai(): void
    {
        $diubah = DB::table('pengaturan_hrd')
            ->where('kunci', 'sinkron_karyawan_terakhir')
            ->update(['nilai' => $this->hariIni()]);

        if ($diubah === 0) {
            $now = now();

            DB::table('pengaturan_hrd')->insert([
                'kunci'       => 'sinkron_karyawan_terakhir',
                'tipe'        => 'TANGGAL',
                'nilai'       => $this->hariIni(),
                'keterangan'  => 'Dicatat otomatis oleh sistem.',
                'tgl_input'   => $now->toDateString(),
                'waktu_input' => $now->format('H:i:s'),
                'user_input'  => 'SYSTEM',
            ]);
        }
    }
}