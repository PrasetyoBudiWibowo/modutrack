<?php

namespace App\Service\Concerns;

trait PeriodeKaryawan
{
    protected function hariIni(): string
    {
        return now('Asia/Jakarta')->toDateString();
    }

    protected function tanggalValid(?string $tgl): bool
    {
        if ($tgl === null || $tgl === '') {
            return false;
        }

        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $tgl);

        return $d !== false && $d->format('Y-m-d') === $tgl;
    }

    protected function geser(string $tgl, int $hari): string
    {
        return (new \DateTimeImmutable($tgl))->modify(($hari >= 0 ? '+' : '') . $hari . ' day')->format('Y-m-d');
    }

    protected function melewatiBatasBulan(string $awal, string $selesai, int $maksBulan): bool
    {
        $mulai        = new \DateTimeImmutable($awal);
        $totalBulan   = ((int) $mulai->format('Y')) * 12 + ((int) $mulai->format('n') - 1) + $maksBulan;
        $tahun        = intdiv($totalBulan, 12);
        $bulan        = $totalBulan % 12 + 1;
        $hariTerakhir = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $tahun, $bulan)))->format('t');

        // Bila tanggal mulai tidak ada di bulan tujuan (mis. 31 Agustus + 6 bulan), akhir bulan dianggap hari terakhirnya
        $hari  = (int) $mulai->format('j');
        $batas = $hari > $hariTerakhir
            ? (new \DateTimeImmutable(sprintf('%04d-%02d-01', $tahun, $bulan)))->modify('+1 month')
            : new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari));

        return (new \DateTimeImmutable($selesai))->modify('+1 day') > $batas;
    }

    /** Dua periode (inklusif) bertabrakan? Tanggal selesai kosong berarti tanpa batas akhir. */
    protected function periodeBertabrakan(string $mulaiA, ?string $selesaiA, string $mulaiB, ?string $selesaiB): bool
    {
        $akhirA = $selesaiA ?? '9999-12-31';
        $akhirB = $selesaiB ?? '9999-12-31';

        return $mulaiA <= $akhirB && $mulaiB <= $akhirA;
    }

    /** Label tampilan periode: BERJALAN, AKAN_DATANG, BERAKHIR, atau DIBATALKAN. */
    protected function statusPeriode(string $mulai, ?string $selesai, string $dibatalkan, string $hariIni): string
    {
        if ($dibatalkan === 'YA') {
            return 'DIBATALKAN';
        }

        if ($mulai > $hariIni) {
            return 'AKAN_DATANG';
        }

        if ($selesai !== null && $selesai < $hariIni) {
            return 'BERAKHIR';
        }

        return 'BERJALAN';
    }
}
