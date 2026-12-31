<?php

namespace App\Service;

use App\Models\KaryawanAtasan;
use App\Models\KaryawanKontrak;
use App\Models\KaryawanPenempatan;
use App\Models\KaryawanStatusKerja;
use App\Models\MasterKaryawan;
use App\Service\Concerns\PeriodeKaryawan;
use Illuminate\Support\Facades\DB;

class KaryawanSinkronService
{
    use PeriodeKaryawan;


    public function sinkron(string $kdKaryawan, ?string $hariIni = null): void
    {
        $hariIni ??= $this->hariIni();

        $karyawan = MasterKaryawan::lockForUpdate()->find($kdKaryawan);

        if (!$karyawan) {
            throw new \DomainException('Karyawan tidak ditemukan', 404);
        }

        $kontrak = KaryawanKontrak::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->orderByDesc('tgl_efektif')
            ->first();

        $penempatan = $this->berlaku(KaryawanPenempatan::where('kd_karyawan', $kdKaryawan)->where('sifat', 'UTAMA'), $hariIni);
        $atasan     = $this->berlaku(KaryawanAtasan::where('kd_karyawan', $kdKaryawan), $hariIni);
        $status     = $this->berlaku(KaryawanStatusKerja::where('kd_karyawan', $kdKaryawan), $hariIni);

        $karyawan->update([
            'kd_jenis_kontrak'        => $kontrak?->kd_jenis_kontrak,
            'tgl_mulai_kontrak'       => $kontrak ? ($kontrak->tgl_mulai ?? $kontrak->tgl_efektif) : null,
            'tgl_akhir_kontrak'       => $kontrak?->tgl_selesai,
            'kd_kontrak_terbaru'      => $kontrak?->kd_kontrak,

            'kd_perusahaan'           => $penempatan?->kd_perusahaan,
            'kd_divisi'               => $penempatan?->kd_divisi,
            'kd_departemen'           => $penempatan?->kd_departemen,
            'kd_jabatan'              => $penempatan?->kd_jabatan,
            'kd_penempatan_berlaku'   => $penempatan?->kd_penempatan,

            'kd_atasan'               => $atasan?->kd_atasan,

            'status_kerja'            => $status?->status_kerja,
            'kd_status_kerja_berlaku' => $status?->kd_status_kerja,

            'tgl_sinkron_terakhir'    => now(),
        ]);
    }

    public function sinkronSemua(?string $hariIni = null): array
    {
        $hariIni ??= $this->hariIni();
        $hasil     = ['diproses' => 0, 'gagal' => []];

        MasterKaryawan::query()
            ->select('kd_karyawan')
            ->orderBy('kd_karyawan')
            ->chunkById(200, function ($baris) use (&$hasil, $hariIni) {
                foreach ($baris as $b) {
                    try {
                        DB::transaction(fn() => $this->sinkron($b->kd_karyawan, $hariIni));
                        $hasil['diproses']++;
                    } catch (\Throwable $e) {
                        $hasil['gagal'][$b->kd_karyawan] = $e->getMessage();
                    }
                }
            }, 'kd_karyawan');

        return $hasil;
    }

    public function periksaSelisih(): array
    {
        return DB::select("
            SELECT
                k.kd_karyawan, k.nomor_induk, k.nama_lengkap,
                k.kd_penempatan_berlaku AS salinan_penempatan,       v.kd_penempatan  AS riwayat_penempatan,
                k.kd_atasan             AS salinan_atasan,           v.kd_atasan      AS riwayat_atasan,
                k.status_kerja          AS salinan_status_kerja,     v.status_kerja   AS riwayat_status_kerja,
                k.kd_kontrak_terbaru    AS salinan_kontrak
            FROM master_karyawan k
            JOIN v_karyawan_saat_ini v ON v.kd_karyawan = k.kd_karyawan
            WHERE k.kd_penempatan_berlaku   IS DISTINCT FROM v.kd_penempatan
                OR k.kd_perusahaan           IS DISTINCT FROM v.kd_perusahaan
                OR k.kd_divisi               IS DISTINCT FROM v.kd_divisi
                OR k.kd_departemen           IS DISTINCT FROM v.kd_departemen
                OR k.kd_jabatan              IS DISTINCT FROM v.kd_jabatan
                OR k.kd_atasan               IS DISTINCT FROM v.kd_atasan
                OR k.status_kerja            IS DISTINCT FROM v.status_kerja
                OR k.kd_status_kerja_berlaku IS DISTINCT FROM v.kd_status_kerja
                OR k.kd_kontrak_terbaru IS DISTINCT FROM (
                    SELECT z.kd_kontrak
                    FROM karyawan_kontrak z
                    WHERE z.kd_karyawan = k.kd_karyawan AND z.dibatalkan = 'TIDAK'
                    ORDER BY z.tgl_efektif DESC
                    LIMIT 1
                )
            ORDER BY k.kd_karyawan
        ");
    }

    private function berlaku($query, string $hariIni)
    {
        return $query->where('dibatalkan', 'TIDAK')
            ->where('tgl_mulai', '<=', $hariIni)
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $hariIni))
            ->orderByDesc('tgl_mulai')
            ->first();
    }
}
