<?php

namespace App\Service;

use App\Models\KaryawanAtasan;
use App\Models\KaryawanKontrak;
use App\Models\KaryawanPenempatan;
use App\Models\KaryawanStatusKerja;
use App\Models\MasterAlasanKeluar;
use App\Models\MasterKaryawan;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;

class KaryawanStatusKerjaService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanKaryawan, PeriodeKaryawan;

    public function __construct(
        private KaryawanKontrakService $kontrak,
        private KaryawanSinkronService $sinkron,
        private KaryawanAkunService $akun,
    ) {}

    private function snapshot(KaryawanStatusKerja|array $s): array
    {
        $x = is_array($s) ? $s : $s->getAttributes();

        return array_intersect_key($x, array_flip(['status_kerja', 'tgl_mulai', 'tgl_selesai', 'kd_alasan_keluar', 'nomor_surat', 'catatan']));
    }

    private function barisBerlaku(string $kdKaryawan, string $tgl)
    {
        return KaryawanStatusKerja::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->where('tgl_mulai', '<=', $tgl)
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $tgl))
            ->lockForUpdate()
            ->first();
    }

    /** Tidak boleh ada status lain yang mulai pada atau setelah $mulai. */
    private function pastikanTidakAdaSesudah(string $kdKaryawan, string $mulai, ?string $kecuali = null): void
    {
        $ada = KaryawanStatusKerja::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->when($kecuali, fn($q) => $q->where('kd_status_kerja', '!=', $kecuali))
            ->where('tgl_mulai', '>=', $mulai)
            ->exists();

        $this->pastikan(!$ada, 'Sudah ada status kerja yang mulai pada atau setelah tanggal itu');
    }

    private function buatBaris(string $kdKaryawan, array $isi, $actor): string
    {
        $kd = $this->nextCode(KaryawanStatusKerja::class, 'kd_status_kerja', 'KSK');

        KaryawanStatusKerja::create([
            'kd_status_kerja' => $kd,
            'kd_karyawan'     => $kdKaryawan,
            'dibatalkan'      => 'TIDAK',
        ] + $isi + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());

        return $kd;
    }

    // ---------------------------------------------------------------- proses

    /**
     * Mengubah antar AKTIF, CUTI_PANJANG, SKORSING; juga mengaktifkan kembali karyawan yang keluar.
     * Untuk CUTI_PANJANG dan SKORSING, tgl_selesai (opsional) adalah hari terakhir status itu; sehari
     * sesudahnya dibuat status AKTIF otomatis. Tanpa tgl_selesai, status terbuka sampai diubah lagi.
     */
    public function prosesUbah(string $kdKaryawan, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kdKaryawan);

        $d = $this->bersihkanTeks($d, [], ['nomor_surat', 'catatan']);

        $status = strtoupper((string) ($d['status_kerja'] ?? ''));
        $mulai  = $d['tgl_mulai'] ?? null;
        $selesai = $d['tgl_selesai'] ?? null;

        $this->pastikan(in_array($status, ['AKTIF', 'CUTI_PANJANG', 'SKORSING'], true), 'Status harus AKTIF, CUTI_PANJANG, atau SKORSING. Untuk keluar gunakan Karyawan Keluar');
        $this->pastikan($this->tanggalValid($mulai), 'Tanggal mulai wajib diisi dan harus valid');

        if ($selesai !== null) {
            $this->pastikan($status !== 'AKTIF', 'Status Aktif tidak memakai tanggal selesai');
            $this->pastikan($this->tanggalValid($selesai) && $selesai >= $mulai, 'Tanggal selesai tidak boleh sebelum tanggal mulai');
        }

        $this->pastikanTidakAdaSesudah($kdKaryawan, $mulai);

        $lama = KaryawanStatusKerja::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->where('tgl_mulai', '<', $mulai)
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $mulai))
            ->lockForUpdate()
            ->first();

        $this->pastikan($lama, 'Karyawan belum punya status kerja pada tanggal itu. Buat kontrak pertamanya lebih dulu');
        $this->pastikan($lama->status_kerja !== $status, 'Status kerja sudah sama pada tanggal itu');

        $peringatan = [];

        if ($lama->status_kerja === 'KELUAR') {
            $alasan = MasterAlasanKeluar::find($lama->kd_alasan_keluar);
            $this->pastikan(
                !$alasan || $alasan->bisa_dipekerjakan_lagi === 'YA',
                'Karyawan ini tidak dapat dipekerjakan kembali (' . ($alasan->nama ?? 'alasan keluar') . ')',
            );
            $this->pastikan($status === 'AKTIF', 'Karyawan yang keluar hanya dapat diaktifkan kembali');
            $peringatan[] = 'Karyawan diaktifkan kembali. Buat kontrak dan penempatan baru. Akun login tidak aktif otomatis; super user perlu mengaktifkannya kembali';
        }

        $sebelum = $this->snapshot($lama);
        $lama->update(['tgl_selesai' => $this->geser($mulai, -1)]);

        $kd = $this->buatBaris($kdKaryawan, [
            'status_kerja' => $status,
            'tgl_mulai'    => $mulai,
            'tgl_selesai'  => $selesai,
            'nomor_surat'  => $d['nomor_surat'] ?? null,
            'catatan'      => $d['catatan'] ?? null,
        ], $actor);

        $this->catatRiwayatKaryawan($kdKaryawan, 'STATUS_KERJA_DIUBAH', 'STATUS_KERJA', $kd, $sebelum, ['status_kerja' => $status, 'tgl_mulai' => $mulai, 'tgl_selesai' => $selesai], $mulai, $d['catatan'] ?? null, $actor);

        // Kembali aktif otomatis sehari setelah masa cuti/skorsing berakhir
        if ($selesai !== null) {
            $kembali = $this->geser($selesai, 1);
            $labelStatus = str_replace('_', ' ', $status);

            $kdKembali = $this->buatBaris($kdKaryawan, [
                'status_kerja' => 'AKTIF',
                'tgl_mulai'    => $kembali,
                'catatan'      => "KEMBALI AKTIF OTOMATIS SETELAH $labelStatus",
            ], $actor);

            $this->catatRiwayatKaryawan($kdKaryawan, 'STATUS_KERJA_DIUBAH', 'STATUS_KERJA', $kdKembali, ['status_kerja' => $status, 'tgl_selesai' => $selesai], ['status_kerja' => 'AKTIF', 'tgl_mulai' => $kembali], $kembali, "Kembali aktif otomatis setelah $labelStatus", $actor);

            $peringatan[] = "Status kembali Aktif otomatis pada $kembali";
        }

        $this->sinkron->sinkron($kdKaryawan);

        return ['kd_status_kerja' => $kd, 'peringatan' => $peringatan];
    }

    /**
     * Karyawan keluar. Input: tgl_hari_terakhir (hari terakhir bekerja), kd_alasan_keluar, nomor_surat?, catatan?.
     * Status KELUAR dimulai sehari setelah hari terakhir. Kontrak, penempatan, dan atasan yang masih terbuka
     * ditutup di hari terakhir. Hari terakhir tidak boleh di masa depan.
     * Akun login dinonaktifkan mulai tanggal keluar (langsung bila sudah tiba, selain itu oleh tugas harian).
     */
    public function prosesKeluar(string $kdKaryawan, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kdKaryawan);

        $d = $this->bersihkanTeks($d, [], ['nomor_surat', 'catatan']);

        $terakhir = $d['tgl_hari_terakhir'] ?? null;
        $this->pastikan($this->tanggalValid($terakhir), 'Tanggal hari terakhir bekerja wajib diisi dan harus valid');
        $this->pastikan($terakhir <= $this->hariIni(), 'Hari terakhir bekerja tidak boleh di masa depan');

        $alasan = !empty($d['kd_alasan_keluar']) ? MasterAlasanKeluar::find($d['kd_alasan_keluar']) : null;
        $this->pastikan($alasan && $alasan->status === 'AKTIF', 'Alasan keluar tidak ditemukan atau tidak aktif');

        $keluar = $this->geser($terakhir, 1);

        // Status terjadwal yang belum berjalan (mis. kembali aktif setelah cuti) dibatalkan otomatis
        $terjadwal = KaryawanStatusKerja::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->where('tgl_mulai', '>=', $keluar)
            ->lockForUpdate()
            ->get();

        foreach ($terjadwal as $t) {
            $this->pastikan($t->status_kerja !== 'KELUAR', 'Karyawan sudah berstatus keluar');
            $sebelumT = $this->snapshot($t);
            $t->update(['dibatalkan' => 'YA', 'alasan_batal' => 'DIBATALKAN OTOMATIS KARENA KARYAWAN KELUAR']);
            $this->catatRiwayatKaryawan($kdKaryawan, 'DIBATALKAN', 'STATUS_KERJA', $t->kd_status_kerja, $sebelumT, ['dibatalkan' => 'YA'], $this->hariIni(), 'Karyawan keluar', $actor);
        }

        $this->pastikanTidakAdaSesudah($kdKaryawan, $keluar);

        $lama = $this->barisBerlaku($kdKaryawan, $terakhir);
        $this->pastikan($lama, 'Karyawan tidak punya status kerja pada tanggal itu');
        $this->pastikan($lama->status_kerja !== 'KELUAR', 'Karyawan sudah berstatus keluar');
        $this->pastikan($lama->tgl_mulai <= $terakhir, 'Hari terakhir bekerja tidak boleh sebelum tanggal mulai status kerja');

        $sebelum = $this->snapshot($lama);
        $lama->update(['tgl_selesai' => $terakhir]);

        // Penempatan terbuka
        $penempatan = KaryawanPenempatan::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>', $terakhir))
            ->lockForUpdate()
            ->get();

        foreach ($penempatan as $p) {
            $this->pastikan($p->tgl_mulai <= $terakhir, 'Ada penempatan yang mulai setelah hari terakhir bekerja. Batalkan lebih dulu');
            $s = $p->getAttributes();
            $p->update(['tgl_selesai' => $terakhir]);
            $this->catatRiwayatKaryawan($kdKaryawan, 'PENEMPATAN_DIAKHIRI', 'PENEMPATAN', $p->kd_penempatan, ['tgl_selesai' => $s['tgl_selesai']], ['tgl_selesai' => $terakhir], $terakhir, 'Karyawan keluar', $actor);
        }

        // Atasan terbuka
        $atasan = KaryawanAtasan::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>', $terakhir))
            ->lockForUpdate()
            ->get();

        foreach ($atasan as $a) {
            $this->pastikan($a->tgl_mulai <= $terakhir, 'Ada data atasan yang mulai setelah hari terakhir bekerja. Batalkan lebih dulu');
            $s = $a->getAttributes();
            $a->update(['tgl_selesai' => $terakhir]);
            $this->catatRiwayatKaryawan($kdKaryawan, 'ATASAN_DIUBAH', 'ATASAN', $a->kd_karyawan_atasan, ['tgl_selesai' => $s['tgl_selesai']], ['tgl_selesai' => $terakhir], $terakhir, 'Karyawan keluar', $actor);
        }

        // Kontrak terbuka
        $sebab = strtoupper($alasan->kode) === 'HABIS_KONTRAK' ? 'HABIS_MASA' : 'DIPUTUS';

        $kontrak = KaryawanKontrak::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->whereNull('sebab_berakhir')
            ->lockForUpdate()
            ->get();

        foreach ($kontrak as $k) {
            $this->kontrak->prosesAkhiri($k->kd_kontrak, [
                'tgl_selesai'     => $k->tgl_selesai !== null && $k->tgl_selesai < $terakhir ? $k->tgl_selesai : $terakhir,
                'sebab_berakhir'  => $sebab,
                'alasan_berakhir' => $alasan->nama,
            ], $actor);
        }

        $kd = $this->buatBaris($kdKaryawan, [
            'status_kerja'     => 'KELUAR',
            'tgl_mulai'        => $keluar,
            'kd_alasan_keluar' => $alasan->kd_alasan_keluar,
            'nomor_surat'      => $d['nomor_surat'] ?? null,
            'catatan'          => $d['catatan'] ?? null,
        ], $actor);

        $this->catatRiwayatKaryawan(
            $kdKaryawan,
            'STATUS_KERJA_DIUBAH',
            'STATUS_KERJA',
            $kd,
            $sebelum,
            ['status_kerja' => 'KELUAR', 'tgl_mulai' => $keluar, 'kd_alasan_keluar' => $alasan->kd_alasan_keluar],
            $keluar,
            $d['catatan'] ?? $alasan->nama,
            $actor,
        );

        $this->sinkron->sinkron($kdKaryawan);

        // Akun login: nonaktif sekarang bila tanggal keluar sudah tiba
        $peringatan = $this->akun->prosesNonaktifkanBilaKeluar($kdKaryawan, $actor);

        // Tanggal keluar besok: akun masih aktif sampai tugas harian berjalan
        if (MasterKaryawan::where('kd_karyawan', $kdKaryawan)->whereNotNull('kd_user')->where('status_kerja', '!=', 'KELUAR')->exists()) {
            $peringatan[] = "Akun login akan dinonaktifkan otomatis pada tanggal keluar ($keluar)";
        }

        $bawahan = MasterKaryawan::where('kd_atasan', $kdKaryawan)->where('status', 'AKTIF')->count();
        if ($bawahan > 0) {
            $peringatan[] = "Karyawan ini masih menjadi atasan $bawahan karyawan. Tetapkan atasan pengganti";
        }

        return ['kd_status_kerja' => $kd, 'tgl_keluar' => $keluar, 'peringatan' => $peringatan];
    }

    /** Membatalkan status yang salah input. Status sebelumnya dibuka kembali; kontrak dan penempatan yang sudah ditutup TIDAK dibuka. */
    public function prosesBatalkan(string $kdStatus, ?string $alasan, $actor): array
    {
        $s = KaryawanStatusKerja::lockForUpdate()->find($kdStatus);
        $this->pastikan($s && $s->dibatalkan === 'TIDAK', 'Status kerja tidak ditemukan', 404);
        $this->ambilKaryawanTerkunci($s->kd_karyawan);

        $alasan = $this->bersihkanTeks(['a' => $alasan], [], ['a'])['a'];
        $this->pastikan($alasan !== null, 'Alasan pembatalan wajib diisi');

        $this->pastikan(
            !KaryawanStatusKerja::where('kd_karyawan', $s->kd_karyawan)->where('dibatalkan', 'TIDAK')->where('tgl_mulai', '>', $s->tgl_mulai)->exists(),
            'Ada status kerja sesudahnya. Batalkan yang terbaru lebih dulu',
        );

        $dibuka = null;
        $sebelumnya = KaryawanStatusKerja::where('kd_karyawan', $s->kd_karyawan)
            ->where('dibatalkan', 'TIDAK')
            ->where('tgl_selesai', $this->geser($s->tgl_mulai, -1))
            ->lockForUpdate()
            ->first();

        $sebelum = $this->snapshot($s);
        $s->update(['dibatalkan' => 'YA', 'alasan_batal' => $alasan]);

        if ($sebelumnya) {
            $sebelumnya->update(['tgl_selesai' => null]);
            $dibuka = $sebelumnya->kd_status_kerja;
        }

        $this->catatRiwayatKaryawan($s->kd_karyawan, 'DIBATALKAN', 'STATUS_KERJA', $s->kd_status_kerja, $sebelum, ['dibatalkan' => 'YA', 'status_dibuka_kembali' => $dibuka], $this->hariIni(), $alasan, $actor);

        $this->sinkron->sinkron($s->kd_karyawan);

        return [
            'kd_status_kerja' => $s->kd_status_kerja,
            'dibuka_kembali'  => $dibuka,
            'peringatan'      => $s->status_kerja === 'KELUAR'
                ? ['Kontrak, penempatan, dan atasan yang ditutup saat keluar tidak dibuka kembali otomatis. Periksa dan buat ulang bila perlu. Akun login yang sudah dinonaktifkan harus diaktifkan kembali manual oleh super user']
                : [],
        ];
    }

    public function ubah(string $kd, array $d, $actor): array
    {
        return $this->transaksi('ubahStatusKerja', fn() => [
            'message' => 'Status kerja berhasil diubah',
            'data'    => $this->prosesUbah($kd, $d, $actor),
        ]);
    }

    public function keluar(string $kd, array $d, $actor): array
    {
        return $this->transaksi('karyawanKeluar', fn() => [
            'message' => 'Karyawan berhasil dicatat keluar',
            'data'    => $this->prosesKeluar($kd, $d, $actor),
        ]);
    }

    public function batalkan(string $kdStatus, ?string $alasan, $actor): array
    {
        return $this->transaksi('batalkanStatusKerja', fn() => [
            'message' => 'Status kerja berhasil dibatalkan',
            'data'    => $this->prosesBatalkan($kdStatus, $alasan, $actor),
        ]);
    }

    public function riwayat(string $kdKaryawan): array
    {
        $hariIni = $this->hariIni();

        return KaryawanStatusKerja::with('alasanKeluar:kd_alasan_keluar,kode,nama')
            ->where('kd_karyawan', $kdKaryawan)
            ->orderByDesc('tgl_mulai')
            ->get()
            ->map(fn($s) => $s->toArray() + [
                'status_tampil' => $this->statusPeriode($s->tgl_mulai, $s->tgl_selesai, $s->dibatalkan, $hariIni),
            ])
            ->all();
    }
}
