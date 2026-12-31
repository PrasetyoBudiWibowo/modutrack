<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\KaryawanAtasan;
use App\Models\KaryawanKontrak;
use App\Models\KaryawanPenempatan;
use App\Models\KaryawanStatusKerja;
use App\Models\MasterJenisKontrak;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;

/**
 * Koreksi periode (tanggal mulai dan tanggal selesai) pada kontrak, penempatan, atasan, dan status kerja
 * yang salah input. Baris yang sudah dibatalkan tidak dapat dikoreksi. Alasan wajib.
 *
 * Aturan yang dijaga di sini (selain pembatas tumpang tindih di database):
 * - periode baru tidak boleh bertabrakan dengan periode lain milik karyawan yang sama;
 * - dua periode yang tadinya saling menyambung (selesai + 1 hari = mulai) harus tetap menyambung,
 *   bila tidak, koreksi ditolak dan pengguna diminta membatalkan lalu membuat ulang;
 * - salinan di master_karyawan disinkronkan, dan riwayat mencatat nilai lama, nilai baru, dan alasan.
 */
class KaryawanKoreksiService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanKaryawan, PeriodeKaryawan;

    private const JENIS = [
        'kontrak' => [
            'model'    => KaryawanKontrak::class,
            'kunci'    => 'kd_kontrak',
            'label'    => 'kontrak',
            'nama'     => 'Kontrak',
            'bagian'   => 'KONTRAK',
            'riwayat'  => 'KONTRAK_DIKOREKSI',
            'log'      => 'KOREKSI-KONTRAK',
        ],
        'penempatan' => [
            'model'    => KaryawanPenempatan::class,
            'kunci'    => 'kd_penempatan',
            'label'    => 'penempatan',
            'nama'     => 'Penempatan',
            'bagian'   => 'PENEMPATAN',
            'riwayat'  => 'PENEMPATAN_DIKOREKSI',
            'log'      => 'KOREKSI-PENEMPATAN',
        ],
        'atasan' => [
            'model'    => KaryawanAtasan::class,
            'kunci'    => 'kd_karyawan_atasan',
            'label'    => 'data atasan',
            'nama'     => 'Data atasan',
            'bagian'   => 'ATASAN',
            'riwayat'  => 'ATASAN_DIKOREKSI',
            'log'      => 'KOREKSI-ATASAN',
        ],
        'status' => [
            'model'    => KaryawanStatusKerja::class,
            'kunci'    => 'kd_status_kerja',
            'label'    => 'status kerja',
            'nama'     => 'Status kerja',
            'bagian'   => 'STATUS_KERJA',
            'riwayat'  => 'STATUS_KERJA_DIKOREKSI',
            'log'      => 'KOREKSI-STATUS-KERJA',
        ],
    ];

    public function __construct(private KaryawanSinkronService $sinkron) {}

    // ---------------------------------------------------------------- pintu masuk

    public function koreksiKontrak(string $kd, array $d, $actor): array
    {
        return $this->jalankan('kontrak', $kd, $d, $actor);
    }

    public function koreksiPenempatan(string $kd, array $d, $actor): array
    {
        return $this->jalankan('penempatan', $kd, $d, $actor);
    }

    public function koreksiAtasan(string $kd, array $d, $actor): array
    {
        return $this->jalankan('atasan', $kd, $d, $actor);
    }

    public function koreksiStatusKerja(string $kd, array $d, $actor): array
    {
        return $this->jalankan('status', $kd, $d, $actor);
    }

    private function jalankan(string $jenis, string $kd, array $d, $actor): array
    {
        $cfg = self::JENIS[$jenis];
        $log = AppLogger::getLogger($cfg['log']);

        $log->info('<=== MULAI MASUK KaryawanKoreksiService =====>');

        $hasil = $this->transaksi('koreksi' . ucfirst($jenis), function () use ($jenis, $kd, $d, $actor, $cfg, $log) {
            $data = $this->proses($jenis, $kd, $d, $actor, $log);

            $log->info('<=== PROSES SIMPAN ATAU UPDATE SELESAI =====>');

            return ['message' => $cfg['nama'] . ' berhasil dikoreksi', 'data' => $data];
        });

        if (!$hasil['status']) {
            $log->warning('<=== ' . $cfg['log'] . ' DITOLAK: ' . $hasil['message'] . ' (' . $kd . ' | OLEH ' . $actor->user_name . ') =====>');
        }

        return $hasil;
    }

    // ---------------------------------------------------------------- proses (dalam transaksi)

    private function proses(string $jenis, string $kd, array $d, $actor, $log): array
    {
        $cfg   = self::JENIS[$jenis];
        $model = $cfg['model'];

        $row = $model::lockForUpdate()->find($kd);
        $this->pastikan($row, $cfg['nama'] . ' tidak ditemukan', 404);
        $log->info('<=== LOLOS LANGKAH CEK KE-2 (BARIS DITEMUKAN: ' . $kd . ') =====>');

        $this->pastikan($row->dibatalkan === 'TIDAK', 'Baris yang sudah dibatalkan tidak dapat dikoreksi');
        $log->info('<=== LOLOS LANGKAH CEK KE-3 (BARIS BELUM DIBATALKAN) =====>');

        $this->ambilKaryawanTerkunci($row->kd_karyawan);

        if ($jenis === 'status') {
            $this->pastikan(
                $row->status_kerja !== 'KELUAR',
                'Status Keluar tidak dapat dikoreksi karena tanggalnya menentukan penutupan kontrak, penempatan, dan atasan. Batalkan status Keluar lalu catat ulang',
            );
        }

        $alasan = $this->bersihkanTeks(['alasan' => $d['alasan'] ?? null], [], ['alasan'])['alasan'];
        $this->pastikan($alasan !== null && mb_strlen($alasan) >= 5, 'Alasan koreksi wajib diisi (minimal 5 karakter)');
        $log->info('<=== LOLOS LANGKAH CEK KE-4 (ALASAN TERISI) =====>');

        // Tanggal lama dan baru. Kontrak tanpa tanggal mulai (karyawan tetap) memakai tanggal efektif sebagai tanggal mulai.
        $mulaiLama   = $jenis === 'kontrak' ? ($row->tgl_mulai ?? $row->tgl_efektif) : $row->tgl_mulai;
        $selesaiLama = $row->tgl_selesai;

        $mulai   = array_key_exists('tgl_mulai', $d) ? $this->kosongJadiNull($d['tgl_mulai']) : $mulaiLama;
        $selesai = array_key_exists('tgl_selesai', $d) ? $this->kosongJadiNull($d['tgl_selesai']) : $selesaiLama;

        $this->pastikan($mulai !== null && $this->tanggalValid($mulai), 'Tanggal mulai wajib diisi dan harus valid');
        $this->pastikan($selesai === null || $this->tanggalValid($selesai), 'Tanggal selesai tidak valid');
        $this->pastikan($selesai === null || $selesai >= $mulai, 'Tanggal selesai tidak boleh sebelum tanggal mulai');

        $jenisKontrak = null;

        if ($jenis === 'kontrak') {
            $jenisKontrak = MasterJenisKontrak::find($row->kd_jenis_kontrak);

            if ($jenisKontrak && $jenisKontrak->wajib_tanggal === 'YA') {
                $this->pastikan($selesai !== null, 'Tanggal selesai wajib diisi untuk jenis kontrak ini');
            }

            if ($row->tgl_mulai === null) {
                $this->pastikan(
                    $selesai === null,
                    'Kontrak tanpa tanggal selesai tidak dapat diberi tanggal selesai lewat Koreksi. Gunakan Akhiri',
                );
            }

            if ($row->tgl_bergabung !== null) {
                $this->pastikan(
                    $row->tgl_bergabung >= $mulai && ($selesai === null || $row->tgl_bergabung <= $selesai),
                    'Tanggal bergabung (' . $row->tgl_bergabung . ') berada di luar periode kontrak yang baru',
                );
            }
        }

        $this->pastikan($mulai !== $mulaiLama || $selesai !== $selesaiLama, 'Tidak ada perubahan data');
        $log->info('<=== LOLOS LANGKAH CEK KE-5 (TANGGAL VALID DAN ADA PERUBAHAN) =====>');

        $bentrok = $this->cariBentrok($jenis, $row, $mulai, $selesai);
        $this->pastikan(!$bentrok, 'Periode bertabrakan dengan ' . $cfg['label'] . ' ' . $this->uraikan($jenis, $bentrok));
        $log->info('<=== LOLOS LANGKAH CEK KE-6 (TIDAK BERTABRAKAN) =====>');

        $this->periksaRantai($jenis, $row, $mulaiLama, $selesaiLama, $mulai, $selesai);
        $log->info('<=== LOLOS LANGKAH CEK KE-7 (RANTAI PERIODE TETAP MENYAMBUNG) =====>');

        $peringatan = [];

        if ($jenis === 'kontrak') {
            $peringatan = $this->periksaBatasKontrak($row, $jenisKontrak, $mulai, $selesai);
            $log->info('<=== LOLOS LANGKAH CEK KE-8 (BATAS JENIS KONTRAK) =====>');
        }

        $sebelum = ['tgl_mulai' => $mulaiLama, 'tgl_selesai' => $selesaiLama];
        $sesudah = ['tgl_mulai' => $mulai, 'tgl_selesai' => $selesai];

        $ubah = ['tgl_selesai' => $selesai];

        if ($jenis === 'kontrak') {
            $ubah += $row->tgl_mulai === null
                ? ['tgl_efektif' => $mulai]
                : ['tgl_mulai' => $mulai, 'tgl_efektif' => $mulai];
        } else {
            $ubah += ['tgl_mulai' => $mulai];
        }

        $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (' . $row->getTable() . ') =====>');

        $row->update($ubah);

        $log->info('<=== SELESAI INSERT ATAU UPDATE (' . $row->getTable() . ') =====>');

        $log->info('<=== MULAI PROSES BUAT RIWAYAT =====>');
        $log->info('<=== MULAI PROSES BUAT PRIMARY KEY =====>');

        [$lamaCatat, $baruCatat] = $this->selisihNilai($sebelum, $sesudah, ['tgl_mulai', 'tgl_selesai']);

        $this->catatRiwayatKaryawan(
            $row->kd_karyawan,
            $cfg['riwayat'],
            $cfg['bagian'],
            $kd,
            $lamaCatat,
            $baruCatat,
            $mulai,
            $alasan,
            $actor,
        );

        $log->info('<=== MULAI PROSES SINKRON (master_karyawan) =====>');

        $this->sinkron->sinkron($row->kd_karyawan);

        $log->info('<=== SELESAI INSERT ATAU UPDATE (master_karyawan) =====>');

        if ($jenis === 'penempatan' && $row->sifat === 'UTAMA') {
            $peringatan = array_merge($peringatan, $this->peringatanKontrakPenempatan($row));
        }

        if ($jenis === 'kontrak') {
            $peringatan = array_merge($peringatan, $this->peringatanPenempatanKontrak($row));
        }

        return [
            $cfg['kunci']  => $kd,
            'tgl_mulai'    => $mulai,
            'tgl_selesai'  => $selesai,
            'peringatan'   => $peringatan,
        ];
    }

    // ---------------------------------------------------------------- pemeriksaan

    private function kosongJadiNull(mixed $v): ?string
    {
        $v = $v === null ? null : trim((string) $v);

        return $v === '' ? null : $v;
    }

    /** Baris lain milik karyawan yang sama (belum dibatalkan) yang periodenya beririsan dengan periode baru. */
    private function cariBentrok(string $jenis, $row, string $mulai, ?string $selesai)
    {
        $cfg   = self::JENIS[$jenis];
        $model = $cfg['model'];
        $awal  = $jenis === 'kontrak' ? 'tgl_efektif' : 'tgl_mulai';

        return $model::where('kd_karyawan', $row->kd_karyawan)
            ->where('dibatalkan', 'TIDAK')
            ->where($cfg['kunci'], '!=', $row->{$cfg['kunci']})
            // penempatan tambahan boleh tumpang tindih; pembatas hanya berlaku di antara penempatan utama
            ->when($jenis === 'penempatan', fn($q) => $row->sifat === 'UTAMA' ? $q->where('sifat', 'UTAMA') : $q->whereRaw('1 = 0'))
            ->where($awal, '<=', $selesai ?? '9999-12-31')
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $mulai))
            ->first();
    }

    private function uraikan(string $jenis, $baris): string
    {
        if (!$baris) {
            return '';
        }

        $kode  = $baris->{self::JENIS[$jenis]['kunci']};
        $awal  = $jenis === 'kontrak' ? ($baris->tgl_mulai ?? $baris->tgl_efektif) : $baris->tgl_mulai;
        $akhir = $baris->tgl_selesai ?? 'sekarang';

        return "$kode ($awal s.d. $akhir)";
    }

    /**
     * Dua periode yang tadinya menyambung harus tetap menyambung. Bila batas bersama digeser,
     * salah satunya akan tumpang tindih (sudah ditolak di atas) atau meninggalkan celah (ditolak di sini).
     */
    private function periksaRantai(string $jenis, $row, string $mulaiLama, ?string $selesaiLama, string $mulai, ?string $selesai): void
    {
        [$sebelumnya, $sesudahnya] = $this->tetangga($jenis, $row, $mulaiLama, $selesaiLama);

        $pesan = 'Perubahan ini memutus rantai ' . self::JENIS[$jenis]['label'] . ' yang saling menyambung. '
            . 'Batalkan ' . self::JENIS[$jenis]['label'] . ' yang bersangkutan lalu buat ulang dengan tanggal yang benar';

        if ($mulai !== $mulaiLama && $sebelumnya) {
            $this->pastikan($sebelumnya->tgl_selesai !== null && $this->geser($sebelumnya->tgl_selesai, 1) === $mulai, $pesan);
        }

        if ($selesai !== $selesaiLama && $sesudahnya) {
            $awalSesudah = $jenis === 'kontrak' ? $sesudahnya->tgl_efektif : $sesudahnya->tgl_mulai;
            $this->pastikan($selesai !== null && $this->geser($selesai, 1) === $awalSesudah, $pesan);
        }
    }

    /** @return array{0:mixed,1:mixed} [baris yang menyambung di depan, baris yang menyambung di belakang] */
    private function tetangga(string $jenis, $row, string $mulaiLama, ?string $selesaiLama): array
    {
        $cfg   = self::JENIS[$jenis];
        $model = $cfg['model'];

        if ($jenis === 'kontrak') {
            $sebelumnya = $row->kd_kontrak_sebelumnya
                ? $model::where('kd_kontrak', $row->kd_kontrak_sebelumnya)->where('dibatalkan', 'TIDAK')->first()
                : null;

            $sesudahnya = $model::where('kd_kontrak_sebelumnya', $row->kd_kontrak)->where('dibatalkan', 'TIDAK')->first();

            return [$sebelumnya, $sesudahnya];
        }

        $dasar = fn() => $model::where('kd_karyawan', $row->kd_karyawan)
            ->where('dibatalkan', 'TIDAK')
            ->where($cfg['kunci'], '!=', $row->{$cfg['kunci']})
            ->when($jenis === 'penempatan', fn($q) => $q->where('sifat', 'UTAMA'));

        if ($jenis === 'penempatan' && $row->sifat !== 'UTAMA') {
            return [null, null];
        }

        $sebelumnya = $dasar()->where('tgl_selesai', $this->geser($mulaiLama, -1))->first();
        $sesudahnya = $selesaiLama !== null ? $dasar()->where('tgl_mulai', $this->geser($selesaiLama, 1))->first() : null;

        return [$sebelumnya, $sesudahnya];
    }

    /** Batas total masa kontrak (mis. PKWT maksimal 60 bulan) tetap berlaku untuk koreksi. @return string[] peringatan */
    private function periksaBatasKontrak($row, ?MasterJenisKontrak $jenis, string $mulai, ?string $selesai): array
    {
        if (!$jenis || !$jenis->maks_total_bulan || $selesai === null) {
            return [];
        }

        $awalRantai = $mulai;

        if ($row->kd_kontrak_awal && $row->kd_kontrak_awal !== $row->kd_kontrak) {
            $awal = KaryawanKontrak::find($row->kd_kontrak_awal);

            if ($awal) {
                $awalRantai = $awal->tgl_mulai ?? $awal->tgl_efektif;
            }
        }

        if (!$this->melewatiBatasBulan($awalRantai, $selesai, (int) $jenis->maks_total_bulan)) {
            return [];
        }

        $pesan = "Total masa kontrak melewati batas {$jenis->maks_total_bulan} bulan";

        if ($jenis->aksi_batas === 'BLOKIR') {
            $this->gagal($pesan);
        }

        return [$pesan];
    }

    /** Tanggal mulai penempatan utama harus berada di dalam masa kontrak di perusahaan yang sama (hanya peringatan). */
    private function peringatanKontrakPenempatan($p): array
    {
        $kontrak = KaryawanKontrak::where('kd_karyawan', $p->kd_karyawan)
            ->where('kd_perusahaan', $p->kd_perusahaan)
            ->where('dibatalkan', 'TIDAK')
            ->where('tgl_efektif', '<=', $p->tgl_mulai)
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $p->tgl_mulai))
            ->first();

        // Hanya tanggal mulai yang diperiksa: penempatan boleh membentang melewati beberapa kontrak berantai
        if (!$kontrak) {
            return ['Tanggal mulai penempatan ini tidak berada di dalam masa kontrak di perusahaan tersebut. Periksa kontraknya'];
        }

        return [];
    }

    /** Setelah kontrak dikoreksi: adakah penempatan utama yang tanggal mulainya tidak tercakup kontrak mana pun (hanya peringatan)? */
    private function peringatanPenempatanKontrak($k): array
    {
        $penempatan = KaryawanPenempatan::where('kd_karyawan', $k->kd_karyawan)
            ->where('kd_perusahaan', $k->kd_perusahaan)
            ->where('sifat', 'UTAMA')
            ->where('dibatalkan', 'TIDAK')
            ->get();

        foreach ($penempatan as $p) {
            if ($this->peringatanKontrakPenempatan($p) !== []) {
                return ['Ada penempatan utama (' . $p->kd_penempatan . ') yang tidak lagi tercakup masa kontrak. Periksa atau koreksi penempatannya'];
            }
        }

        return [];
    }
}
