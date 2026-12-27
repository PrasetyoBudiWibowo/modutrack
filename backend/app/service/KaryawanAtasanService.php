<?php

namespace App\Service;

use App\Models\KaryawanAtasan;
use App\Models\MasterKaryawan;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;
use Illuminate\Support\Facades\DB;

class KaryawanAtasanService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanKaryawan, PeriodeKaryawan;

    private const MAKS_TINGKAT = 20;

    public function __construct(private KaryawanSinkronService $sinkron) {}

    private function snapshot(KaryawanAtasan|array $a): array
    {
        $x = is_array($a) ? $a : $a->getAttributes();

        return array_intersect_key($x, array_flip(['kd_atasan', 'sumber', 'tgl_mulai', 'tgl_selesai', 'alasan']));
    }

    private function pastikanTidakBerputar(string $kdKaryawan, string $kdAtasan): void
    {
        $naik = $kdAtasan;

        for ($i = 0; $i < self::MAKS_TINGKAT && $naik; $i++) {
            $this->pastikan($naik !== $kdKaryawan, 'Atasan yang dipilih berada di bawah karyawan ini, sehingga membentuk rantai atasan yang berputar');
            $naik = MasterKaryawan::where('kd_karyawan', $naik)->value('kd_atasan');
        }
    }

    public function prosesTetapkan(string $kdKaryawan, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kdKaryawan);

        $d = $this->bersihkanTeks($d, [], ['alasan']);

        $kdAtasan = $d['kd_atasan'] ?? null;
        $mulai    = $d['tgl_mulai'] ?? null;
        $sumber   = strtoupper((string) ($d['sumber'] ?? 'MANUAL'));

        $this->pastikan($kdAtasan, 'Atasan wajib dipilih');
        $this->pastikan($kdAtasan !== $kdKaryawan, 'Karyawan tidak boleh menjadi atasan dirinya sendiri');
        $this->pastikan($this->tanggalValid($mulai), 'Tanggal mulai wajib diisi dan harus valid');
        $this->pastikan(in_array($sumber, ['USULAN_POHON', 'MANUAL'], true), 'Sumber harus USULAN_POHON atau MANUAL');

        $atasan = MasterKaryawan::find($kdAtasan);
        $this->pastikan($atasan && $atasan->status === 'AKTIF', 'Atasan tidak ditemukan atau tidak aktif');
        $this->pastikan($atasan->status_kerja !== 'KELUAR', 'Atasan yang dipilih sudah keluar');

        $this->pastikanTidakBerputar($kdKaryawan, $kdAtasan);

        $terbuka = KaryawanAtasan::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $mulai))
            ->orderBy('tgl_mulai')
            ->lockForUpdate()
            ->get();

        $lama = null;

        foreach ($terbuka as $t) {
            $this->pastikan($t->tgl_mulai < $mulai, 'Sudah ada atasan yang mulai pada atau setelah tanggal itu. Batalkan atau pilih tanggal yang lebih baru');
            $this->pastikan($t->kd_atasan !== $kdAtasan, 'Karyawan ini sudah memakai atasan yang sama pada tanggal itu');

            $lama = $this->snapshot($t);
            $t->update(['tgl_selesai' => $this->geser($mulai, -1)]);
        }

        $kd = $this->nextCode(KaryawanAtasan::class, 'kd_karyawan_atasan', 'KAT');

        $data = [
            'kd_karyawan_atasan' => $kd,
            'kd_karyawan'        => $kdKaryawan,
            'kd_atasan'          => $kdAtasan,
            'sumber'             => $sumber,
            'tgl_mulai'          => $mulai,
            'tgl_selesai'        => null,
            'alasan'             => $d['alasan'] ?? null,
            'dibatalkan'         => 'TIDAK',
        ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields();

        KaryawanAtasan::create($data);

        $this->catatRiwayatKaryawan($kdKaryawan, 'ATASAN_DIUBAH', 'ATASAN', $kd, $lama, $this->snapshot($data), $mulai, $d['alasan'] ?? null, $actor);

        $this->sinkron->sinkron($kdKaryawan);

        return ['kd_karyawan_atasan' => $kd];
    }

    public function prosesTutup(string $kdAtasanRow, ?string $tglSelesai, ?string $alasan, $actor): array
    {
        $a = KaryawanAtasan::lockForUpdate()->find($kdAtasanRow);
        $this->pastikan($a && $a->dibatalkan === 'TIDAK', 'Data atasan tidak ditemukan', 404);
        $this->ambilKaryawanTerkunci($a->kd_karyawan);

        $this->pastikan($this->tanggalValid($tglSelesai), 'Tanggal selesai wajib diisi dan harus valid');
        $this->pastikan($tglSelesai >= $a->tgl_mulai, 'Tanggal selesai tidak boleh sebelum tanggal mulai');
        $this->pastikan($a->tgl_selesai === null || $tglSelesai <= $a->tgl_selesai, 'Tanggal selesai tidak boleh melewati tanggal selesai semula');

        $sebelum = $this->snapshot($a);
        $a->update(['tgl_selesai' => $tglSelesai]);

        $this->catatRiwayatKaryawan($a->kd_karyawan, 'ATASAN_DIUBAH', 'ATASAN', $a->kd_karyawan_atasan, $sebelum, $this->snapshot($a->refresh()), $tglSelesai, $alasan, $actor);

        $this->sinkron->sinkron($a->kd_karyawan);

        return ['kd_karyawan_atasan' => $a->kd_karyawan_atasan];
    }

    public function prosesBatalkan(string $kdAtasanRow, ?string $alasan, $actor): array
    {
        $a = KaryawanAtasan::lockForUpdate()->find($kdAtasanRow);
        $this->pastikan($a && $a->dibatalkan === 'TIDAK', 'Data atasan tidak ditemukan', 404);
        $this->ambilKaryawanTerkunci($a->kd_karyawan);

        $alasan = $this->bersihkanTeks(['a' => $alasan], [], ['a'])['a'];
        $this->pastikan($alasan !== null, 'Alasan pembatalan wajib diisi');

        $dibuka = null;
        $sebelumnya = KaryawanAtasan::where('kd_karyawan', $a->kd_karyawan)
            ->where('dibatalkan', 'TIDAK')
            ->where('tgl_selesai', $this->geser($a->tgl_mulai, -1))
            ->lockForUpdate()
            ->first();

        $sebelum = $this->snapshot($a);

        // Batalkan dulu, baru buka yang sebelumnya: kalau terbalik, periodenya tumpang tindih sesaat
        $a->update(['dibatalkan' => 'YA', 'alasan_batal' => $alasan]);

        if ($sebelumnya) {
            $sebelumnya->update(['tgl_selesai' => $a->tgl_selesai]);
            $dibuka = $sebelumnya->kd_karyawan_atasan;
        }

        $this->catatRiwayatKaryawan($a->kd_karyawan, 'DIBATALKAN', 'ATASAN', $a->kd_karyawan_atasan, $sebelum, ['dibatalkan' => 'YA', 'atasan_dibuka_kembali' => $dibuka], $this->hariIni(), $alasan, $actor);

        $this->sinkron->sinkron($a->kd_karyawan);

        return ['kd_karyawan_atasan' => $a->kd_karyawan_atasan, 'dibuka_kembali' => $dibuka];
    }


    public function tetapkan(string $kd, array $d, $actor): array
    {
        return $this->transaksi('tetapkanAtasan', fn() => [
            'message' => 'Atasan berhasil ditetapkan',
            'data'    => $this->prosesTetapkan($kd, $d, $actor),
        ]);
    }

    public function tutup(string $kdRow, ?string $tglSelesai, ?string $alasan, $actor): array
    {
        return $this->transaksi('tutupAtasan', fn() => [
            'message' => 'Atasan berhasil diakhiri',
            'data'    => $this->prosesTutup($kdRow, $tglSelesai, $alasan, $actor),
        ]);
    }

    public function batalkan(string $kdRow, ?string $alasan, $actor): array
    {
        return $this->transaksi('batalkanAtasan', fn() => [
            'message' => 'Data atasan berhasil dibatalkan',
            'data'    => $this->prosesBatalkan($kdRow, $alasan, $actor),
        ]);
    }

    public function usulan(string $kdKaryawan): array
    {
        $k = MasterKaryawan::find($kdKaryawan);
        $this->pastikan($k, 'Karyawan tidak ditemukan', 404);

        if (!$k->kd_jabatan) {
            return ['status' => true, 'data' => []];
        }

        $kdJabatan = $k->kd_jabatan;

        for ($i = 0; $i < self::MAKS_TINGKAT; $i++) {
            $induk = DB::table('master_jabatan')->where('kd_jabatan', $kdJabatan)->value('kd_induk');

            if (!$induk) {
                break;
            }

            $pemegang = MasterKaryawan::query()
                ->where('kd_jabatan', $induk)
                ->where('kd_perusahaan', $k->kd_perusahaan)
                ->where('status', 'AKTIF')
                ->where('kd_karyawan', '!=', $kdKaryawan)
                ->where(fn($q) => $q->whereNull('status_kerja')->orWhere('status_kerja', '!=', 'KELUAR'))
                ->orderBy('nama_lengkap')
                ->get(['kd_karyawan', 'nomor_induk', 'nama_lengkap', 'kd_jabatan']);

            if ($pemegang->isNotEmpty()) {
                return ['status' => true, 'data' => $pemegang->all()];
            }

            $kdJabatan = $induk;
        }

        return ['status' => true, 'data' => []];
    }
}
