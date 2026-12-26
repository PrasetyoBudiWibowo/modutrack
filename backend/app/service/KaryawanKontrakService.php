<?php

namespace App\Service;

use App\Models\KaryawanKontrak;
use App\Models\KaryawanStatusKerja;
use App\Models\MasterJenisKontrak;
use App\Models\MasterPerusahaan;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;

/**
 * Kontrak karyawan. Metode proses*() harus dipanggil di dalam transaksi (dan melempar
 * DomainException bila gagal); metode publik lainnya membungkusnya dengan transaksi sendiri.
 */
class KaryawanKontrakService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanKaryawan, PeriodeKaryawan;

    private const PESAN_UNIK = [
        'karyawan_kontrak_nomor_unique' => 'Nomor kontrak sudah dipakai di perusahaan ini',
    ];

    /** Sebab yang diisi HRD. DIPERPANJANG dan DIANGKAT_TETAP diisi otomatis oleh alurnya sendiri. */
    private const SEBAB_MANUAL = ['HABIS_MASA', 'DIPUTUS', 'MUTASI'];

    public function __construct(
        private KaryawanSinkronService $sinkron,
        private DokumenKaryawanService $dokumen,
    ) {}

    private function ambilJenis(?string $kd): MasterJenisKontrak
    {
        $jenis = $kd ? MasterJenisKontrak::find($kd) : null;
        $this->pastikan($jenis && $jenis->status === 'AKTIF', 'Jenis kontrak tidak ditemukan atau tidak aktif');

        return $jenis;
    }

    private function ambilPerusahaan(?string $kd): MasterPerusahaan
    {
        $p = $kd ? MasterPerusahaan::find($kd) : null;
        $this->pastikan($p && $p->status === 'AKTIF', 'Perusahaan tidak ditemukan atau tidak aktif');

        return $p;
    }

    private function ambilKontrakTerkunci(string $kd): KaryawanKontrak
    {
        $k = KaryawanKontrak::lockForUpdate()->find($kd);
        $this->pastikan($k && $k->dibatalkan === 'TIDAK', 'Kontrak tidak ditemukan', 404);

        return $k;
    }

    /** @return array{0:?string,1:?string,2:string} [tgl_mulai, tgl_selesai, tgl_efektif] */
    private function tentukanTanggal(MasterJenisKontrak $jenis, array $d): array
    {
        $mulai   = $d['tgl_mulai'] ?? null;
        $selesai = $d['tgl_selesai'] ?? null;

        $mulai   = $mulai === '' ? null : $mulai;
        $selesai = $selesai === '' ? null : $selesai;

        $this->pastikan($mulai === null || $this->tanggalValid($mulai), 'Tanggal mulai tidak valid');
        $this->pastikan($selesai === null || $this->tanggalValid($selesai), 'Tanggal selesai tidak valid');

        if ($jenis->wajib_tanggal === 'YA') {
            $this->pastikan($mulai !== null && $selesai !== null, 'Tanggal mulai dan tanggal selesai wajib diisi untuk jenis kontrak ini');
            $this->pastikan($selesai >= $mulai, 'Tanggal selesai tidak boleh sebelum tanggal mulai');

            return [$mulai, $selesai, $mulai];
        }

        // Jenis tanpa tanggal (karyawan tetap): tanggal mulai dan selesai boleh kosong
        $this->pastikan($selesai === null || $mulai !== null, 'Tanggal selesai tidak boleh diisi tanpa tanggal mulai');
        $this->pastikan($selesai === null || $selesai >= $mulai, 'Tanggal selesai tidak boleh sebelum tanggal mulai');

        $efektif = $mulai ?? ($d['tgl_efektif'] ?? null);
        $this->pastikan($efektif !== null && $this->tanggalValid($efektif), 'Tanggal efektif (tanggal pengangkatan) wajib diisi dan harus valid');

        return [$mulai, $selesai, $efektif];
    }

    /** Tanggal bergabung boleh berbeda dari awal kontrak, tetapi harus berada di dalam masa kontrak. */
    private function tentukanBergabung(array $d, string $efektif, ?string $selesai): ?string
    {
        $bergabung = $d['tgl_bergabung'] ?? null;

        if ($bergabung === null || $bergabung === '') {
            return null;
        }

        $this->pastikan($this->tanggalValid($bergabung), 'Tanggal bergabung tidak valid');
        $this->pastikan($bergabung >= $efektif, 'Tanggal bergabung tidak boleh sebelum awal kontrak (' . $efektif . ')');
        $this->pastikan($selesai === null || $bergabung <= $selesai, 'Tanggal bergabung tidak boleh setelah tanggal selesai kontrak');

        return $bergabung;
    }

    /** Pesan ramah sebelum database menolak lewat pembatas tumpang tindih. */
    private function pastikanTidakBertabrakan(string $kdKaryawan, string $kdPerusahaan, string $efektif, ?string $selesai, ?string $kecuali = null): void
    {
        $bentrok = KaryawanKontrak::with('perusahaan:kd_perusahaan,nama')
            ->where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->when($kecuali, fn($q) => $q->where('kd_kontrak', '!=', $kecuali))
            ->where('tgl_efektif', '<=', $selesai ?? '9999-12-31')
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $efektif))
            ->first();

        if (!$bentrok) {
            return;
        }

        if ($bentrok->kd_perusahaan !== $kdPerusahaan) {
            $this->gagal('Karyawan masih punya kontrak yang berjalan di ' . ($bentrok->perusahaan->nama ?? $bentrok->kd_perusahaan)
                . '. Tutup kontrak itu lebih dulu sebelum membuat kontrak baru');
        }

        $this->gagal('Periode kontrak bertabrakan dengan kontrak ' . ($bentrok->nomor_kontrak ?: $bentrok->kd_kontrak));
    }

    /**
     * Memeriksa batas jenis kontrak. Aksi BLOKIR menolak; aksi PERINGATAN mengembalikan pesan.
     *
     * @return string[] peringatan
     */
    private function periksaBatas(MasterJenisKontrak $jenis, ?string $awalRantai, ?string $selesai, int $perpanjanganKe): array
    {
        $pesan = [];

        if (
            $jenis->maks_total_bulan && $awalRantai && $selesai
            && $this->melewatiBatasBulan($awalRantai, $selesai, (int) $jenis->maks_total_bulan)
        ) {
            $pesan[] = "Total masa kontrak melewati batas {$jenis->maks_total_bulan} bulan";
        }

        if ($jenis->maks_perpanjangan !== null && $perpanjanganKe > (int) $jenis->maks_perpanjangan) {
            $pesan[] = "Perpanjangan ke-$perpanjanganKe melewati batas {$jenis->maks_perpanjangan} kali";
        }

        if ($pesan && $jenis->aksi_batas === 'BLOKIR') {
            $this->gagal(implode('. ', $pesan));
        }

        return $pesan;
    }

    private function pastikanNomorBelumDipakai(string $kdPerusahaan, ?string $nomor): void
    {
        if ($nomor === null) {
            return;
        }

        $this->pastikan(
            !KaryawanKontrak::where('kd_perusahaan', $kdPerusahaan)
                ->whereRaw('LOWER(nomor_kontrak) = ?', [strtolower($nomor)])
                ->where('dibatalkan', 'TIDAK')
                ->exists(),
            'Nomor kontrak sudah dipakai di perusahaan ini',
        );
    }

    private function snapshot(KaryawanKontrak|array $k): array
    {
        $a = is_array($k) ? $k : $k->getAttributes();

        return array_intersect_key($a, array_flip([
            'kd_perusahaan',
            'kd_jenis_kontrak',
            'nomor_kontrak',
            'perpanjangan_ke',
            'tgl_mulai',
            'tgl_selesai',
            'tgl_efektif',
            'tgl_bergabung',
            'sebab_berakhir',
        ]));
    }

    private function peringatanDokumen(MasterJenisKontrak $jenis): array
    {
        return $jenis->wajib_dokumen === 'YA'
            ? ['Dokumen kontrak belum diunggah. Unggah ke kategori Kontrak agar riwayat kontrak lengkap']
            : [];
    }

    /**
     * Kontrak pertama membuat status kerja awal (AKTIF). Karyawan yang berstatus KELUAR
     * harus diaktifkan kembali lebih dulu lewat Status Kerja.
     */
    private function siapkanStatusKerja(string $kdKaryawan, string $efektif, $actor): void
    {
        $baris = KaryawanStatusKerja::where('kd_karyawan', $kdKaryawan)->where('dibatalkan', 'TIDAK');

        if (!(clone $baris)->exists()) {
            KaryawanStatusKerja::create([
                'kd_status_kerja' => $this->nextCode(KaryawanStatusKerja::class, 'kd_status_kerja', 'KSK'),
                'kd_karyawan'     => $kdKaryawan,
                'status_kerja'    => 'AKTIF',
                'tgl_mulai'       => $efektif,
                'dibatalkan'      => 'TIDAK',
            ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());

            return;
        }

        $keluar = (clone $baris)->where('status_kerja', 'KELUAR')
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $efektif))
            ->exists();

        $this->pastikan(!$keluar, 'Karyawan berstatus keluar. Aktifkan kembali lewat Status Kerja sebelum membuat kontrak baru');
    }

    // ---------------------------------------------------------------- proses (dalam transaksi)

    /** Kontrak pertama, atau kontrak di perusahaan baru. Bukan perpanjangan. */
    public function prosesBuat(string $kdKaryawan, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kdKaryawan);

        $d = $this->bersihkanTeks($d, [], ['nomor_kontrak', 'keterangan']);

        $perusahaan = $this->ambilPerusahaan($d['kd_perusahaan'] ?? null);
        $jenis      = $this->ambilJenis($d['kd_jenis_kontrak'] ?? null);

        [$mulai, $selesai, $efektif] = $this->tentukanTanggal($jenis, $d);
        $bergabung = $this->tentukanBergabung($d, $efektif, $selesai);

        $this->pastikanTidakBertabrakan($kdKaryawan, $perusahaan->kd_perusahaan, $efektif, $selesai);
        $this->pastikanNomorBelumDipakai($perusahaan->kd_perusahaan, $d['nomor_kontrak'] ?? null);

        $peringatan = $this->periksaBatas($jenis, $mulai, $selesai, 0);

        $this->siapkanStatusKerja($kdKaryawan, $efektif, $actor);

        $kd = $this->nextCode(KaryawanKontrak::class, 'kd_kontrak', 'KTR');

        $data = [
            'kd_kontrak'       => $kd,
            'kd_karyawan'      => $kdKaryawan,
            'kd_perusahaan'    => $perusahaan->kd_perusahaan,
            'kd_jenis_kontrak' => $jenis->kd_jenis_kontrak,
            'nomor_kontrak'    => $d['nomor_kontrak'] ?? null,
            'perpanjangan_ke'  => 0,
            'tgl_mulai'        => $mulai,
            'tgl_selesai'      => $selesai,
            'tgl_efektif'      => $efektif,
            'tgl_bergabung'    => $bergabung,
            'keterangan'       => $d['keterangan'] ?? null,
            'dibatalkan'       => 'TIDAK',
        ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields();

        KaryawanKontrak::create($data);

        $this->catatRiwayatKaryawan($kdKaryawan, 'KONTRAK_BARU', 'KONTRAK', $kd, null, $this->snapshot($data), $efektif, null, $actor);

        $this->sinkron->sinkron($kdKaryawan);

        return ['kd_kontrak' => $kd, 'peringatan' => array_merge($peringatan, $this->peringatanDokumen($jenis))];
    }

    /** Kontrak baru yang menyambung kontrak lama di perusahaan yang sama. */
    public function prosesPerpanjang(string $kdKontrakLama, array $d, $actor): array
    {
        $lama = $this->ambilKontrakTerkunci($kdKontrakLama);
        $this->ambilKaryawanTerkunci($lama->kd_karyawan);

        $d = $this->bersihkanTeks($d, [], ['nomor_kontrak', 'keterangan']);

        $this->pastikan($lama->sebab_berakhir === null, 'Kontrak ini sudah diakhiri atau sudah diperpanjang');
        $this->pastikan($lama->tgl_selesai !== null, 'Kontrak tanpa tanggal selesai tidak dapat diperpanjang');

        $jenis = $this->ambilJenis($d['kd_jenis_kontrak'] ?? $lama->kd_jenis_kontrak);
        $this->pastikan(
            $jenis->wajib_tanggal === 'YA',
            'Jenis kontrak tanpa tanggal tidak dapat dipakai untuk perpanjangan. Gunakan Angkat Tetap',
        );

        $mulai = $this->geser($lama->tgl_selesai, 1);

        if (!empty($d['tgl_mulai'])) {
            $this->pastikan($d['tgl_mulai'] === $mulai, "Perpanjangan harus dimulai sehari setelah kontrak lama berakhir ($mulai)");
        }

        $d['tgl_mulai'] = $mulai;
        [, $selesai, $efektif] = $this->tentukanTanggal($jenis, $d);

        $kdAwal = $lama->kd_kontrak_awal ?? $lama->kd_kontrak;
        $awal   = $kdAwal === $lama->kd_kontrak ? $lama : KaryawanKontrak::find($kdAwal);

        $perpanjanganKe = $lama->perpanjangan_ke + 1;
        $peringatan     = $this->periksaBatas($jenis, $awal?->tgl_mulai ?? $awal?->tgl_efektif, $selesai, $perpanjanganKe);

        $this->pastikanTidakBertabrakan($lama->kd_karyawan, $lama->kd_perusahaan, $efektif, $selesai, $lama->kd_kontrak);
        $this->pastikanNomorBelumDipakai($lama->kd_perusahaan, $d['nomor_kontrak'] ?? null);

        $lama->update(['sebab_berakhir' => 'DIPERPANJANG']);

        $kd = $this->nextCode(KaryawanKontrak::class, 'kd_kontrak', 'KTR');

        $data = [
            'kd_kontrak'            => $kd,
            'kd_karyawan'           => $lama->kd_karyawan,
            'kd_perusahaan'         => $lama->kd_perusahaan,
            'kd_jenis_kontrak'      => $jenis->kd_jenis_kontrak,
            'nomor_kontrak'         => $d['nomor_kontrak'] ?? null,
            'perpanjangan_ke'       => $perpanjanganKe,
            'kd_kontrak_sebelumnya' => $lama->kd_kontrak,
            'kd_kontrak_awal'       => $kdAwal,
            'tgl_mulai'             => $mulai,
            'tgl_selesai'           => $selesai,
            'tgl_efektif'           => $efektif,
            'keterangan'            => $d['keterangan'] ?? null,
            'dibatalkan'            => 'TIDAK',
        ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields();

        KaryawanKontrak::create($data);

        $this->catatRiwayatKaryawan(
            $lama->kd_karyawan,
            'KONTRAK_DIPERPANJANG',
            'KONTRAK',
            $kd,
            ['kd_kontrak' => $lama->kd_kontrak, 'sebab_berakhir' => null],
            $this->snapshot($data) + ['kd_kontrak_sebelumnya' => $lama->kd_kontrak],
            $efektif,
            null,
            $actor,
        );

        $this->sinkron->sinkron($lama->kd_karyawan);

        return ['kd_kontrak' => $kd, 'peringatan' => array_merge($peringatan, $this->peringatanDokumen($jenis))];
    }

    /** Berubah menjadi karyawan tetap: kontrak lama ditutup sehari sebelum tanggal pengangkatan. */
    public function prosesAngkatTetap(string $kdKaryawan, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kdKaryawan);

        $d = $this->bersihkanTeks($d, [], ['nomor_kontrak', 'keterangan']);

        $efektif = $d['tgl_efektif'] ?? null;
        $this->pastikan($this->tanggalValid($efektif), 'Tanggal pengangkatan wajib diisi dan harus valid');

        $jenis = $this->ambilJenis($d['kd_jenis_kontrak'] ?? null);
        $this->pastikan($jenis->wajib_tanggal === 'TIDAK', 'Pilih jenis kontrak karyawan tetap (jenis tanpa tanggal)');

        $lama = KaryawanKontrak::with('jenis:kd_jenis_kontrak,wajib_tanggal')
            ->where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->whereNull('sebab_berakhir')
            ->orderByDesc('tgl_efektif')
            ->lockForUpdate()
            ->first();

        $this->pastikan($lama, 'Karyawan tidak punya kontrak yang berjalan');
        $this->pastikan($lama->jenis->wajib_tanggal === 'YA', 'Karyawan sudah berstatus tetap');

        $akhirBaru = $this->geser($efektif, -1);

        $this->pastikan($lama->tgl_selesai >= $akhirBaru, 'Kontrak lama sudah berakhir sebelum tanggal pengangkatan. Buat kontrak tetap lewat Kontrak Baru');
        $this->pastikan($akhirBaru >= $lama->tgl_mulai, 'Tanggal pengangkatan harus setelah tanggal mulai kontrak lama');

        $this->pastikanTidakBertabrakan($kdKaryawan, $lama->kd_perusahaan, $efektif, null, $lama->kd_kontrak);
        $this->pastikanNomorBelumDipakai($lama->kd_perusahaan, $d['nomor_kontrak'] ?? null);

        $lamaSebelum = $this->snapshot($lama);

        $lama->update([
            'tgl_selesai_rencana' => $lama->tgl_selesai_rencana ?? ($lama->tgl_selesai !== $akhirBaru ? $lama->tgl_selesai : null),
            'tgl_selesai'         => $akhirBaru,
            'sebab_berakhir'      => 'DIANGKAT_TETAP',
        ]);

        $kd = $this->nextCode(KaryawanKontrak::class, 'kd_kontrak', 'KTR');

        $data = [
            'kd_kontrak'            => $kd,
            'kd_karyawan'           => $kdKaryawan,
            'kd_perusahaan'         => $lama->kd_perusahaan,
            'kd_jenis_kontrak'      => $jenis->kd_jenis_kontrak,
            'nomor_kontrak'         => $d['nomor_kontrak'] ?? null,
            'perpanjangan_ke'       => 0,
            'kd_kontrak_sebelumnya' => $lama->kd_kontrak,
            'kd_kontrak_awal'       => $lama->kd_kontrak_awal ?? $lama->kd_kontrak,
            'tgl_mulai'             => null,
            'tgl_selesai'           => null,
            'tgl_efektif'           => $efektif,
            'keterangan'            => $d['keterangan'] ?? null,
            'dibatalkan'            => 'TIDAK',
        ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields();

        KaryawanKontrak::create($data);

        $this->catatRiwayatKaryawan(
            $kdKaryawan,
            'DIANGKAT_TETAP',
            'KONTRAK',
            $kd,
            $lamaSebelum,
            $this->snapshot($data) + ['kd_kontrak_sebelumnya' => $lama->kd_kontrak],
            $efektif,
            null,
            $actor,
        );

        $this->sinkron->sinkron($kdKaryawan);

        return ['kd_kontrak' => $kd, 'peringatan' => $this->peringatanDokumen($jenis)];
    }

    /** Menutup kontrak (habis masa, diputus, atau mutasi). Tidak membuat kontrak baru. */
    public function prosesAkhiri(string $kdKontrak, array $d, $actor): array
    {
        $k = $this->ambilKontrakTerkunci($kdKontrak);
        $this->ambilKaryawanTerkunci($k->kd_karyawan);

        $d = $this->bersihkanTeks($d, [], ['alasan_berakhir']);

        $this->pastikan($k->sebab_berakhir === null, 'Kontrak ini sudah diakhiri');

        $selesai = $d['tgl_selesai'] ?? null;
        $this->pastikan($this->tanggalValid($selesai), 'Tanggal selesai wajib diisi dan harus valid');

        $sebab = strtoupper((string) ($d['sebab_berakhir'] ?? ''));
        $this->pastikan(in_array($sebab, self::SEBAB_MANUAL, true), 'Sebab berakhir harus salah satu dari: ' . implode(', ', self::SEBAB_MANUAL));

        $acuan = $k->tgl_mulai ?? $k->tgl_efektif;
        $this->pastikan($selesai >= $acuan, 'Tanggal selesai tidak boleh sebelum tanggal mulai kontrak');
        $this->pastikan($k->tgl_selesai === null || $selesai <= $k->tgl_selesai, 'Tanggal selesai tidak boleh melewati tanggal selesai kontrak. Untuk memperpanjang gunakan Perpanjang');

        $sebelum = $this->snapshot($k);

        $ubah = [
            'tgl_selesai'     => $selesai,
            'sebab_berakhir'  => $sebab,
            'alasan_berakhir' => $d['alasan_berakhir'] ?? null,
        ];

        // Kontrak tanpa tanggal (tetap) yang ditutup: tanggal mulai diisi dari tanggal efektif,
        // karena database mensyaratkan tanggal mulai bila tanggal selesai terisi.
        if ($k->tgl_mulai === null) {
            $ubah['tgl_mulai'] = $k->tgl_efektif;
        }

        // Simpan tanggal selesai semula bila dipersingkat
        if ($k->tgl_selesai !== null && $k->tgl_selesai !== $selesai) {
            $ubah['tgl_selesai_rencana'] = $k->tgl_selesai_rencana ?? $k->tgl_selesai;
        }

        $k->update($ubah);

        $this->catatRiwayatKaryawan(
            $k->kd_karyawan,
            'KONTRAK_DIAKHIRI',
            'KONTRAK',
            $k->kd_kontrak,
            $sebelum,
            $this->snapshot($k->refresh()),
            $selesai,
            $d['alasan_berakhir'] ?? null,
            $actor,
        );

        $this->sinkron->sinkron($k->kd_karyawan);

        return ['kd_kontrak' => $k->kd_kontrak];
    }

    /** Membatalkan kontrak yang salah input. Barisnya tetap tersimpan. */
    public function prosesBatalkan(string $kdKontrak, ?string $alasan, $actor): array
    {
        $k = $this->ambilKontrakTerkunci($kdKontrak);
        $this->ambilKaryawanTerkunci($k->kd_karyawan);

        $alasan = $this->bersihkanTeks(['alasan' => $alasan], [], ['alasan'])['alasan'];
        $this->pastikan($alasan !== null, 'Alasan pembatalan wajib diisi');

        $this->pastikan(
            !KaryawanKontrak::where('kd_kontrak_sebelumnya', $k->kd_kontrak)->where('dibatalkan', 'TIDAK')->exists(),
            'Kontrak ini sudah punya kontrak penerus. Batalkan kontrak penerusnya lebih dulu',
        );

        $dibukaKembali = null;

        // Kontrak sebelumnya yang ditutup oleh kontrak ini dibuka kembali
        if ($k->kd_kontrak_sebelumnya) {
            $s = KaryawanKontrak::lockForUpdate()->find($k->kd_kontrak_sebelumnya);

            if ($s && $s->dibatalkan === 'TIDAK' && in_array($s->sebab_berakhir, ['DIPERPANJANG', 'DIANGKAT_TETAP'], true)) {
                $s->update([
                    'tgl_selesai'         => $s->tgl_selesai_rencana ?? $s->tgl_selesai,
                    'tgl_selesai_rencana' => null,
                    'sebab_berakhir'      => null,
                ]);
                $dibukaKembali = $s->kd_kontrak;
            }
        }

        $sebelum = $this->snapshot($k);

        $k->update(['dibatalkan' => 'YA', 'alasan_batal' => $alasan]);

        $berkasDihapus = $this->dokumen->prosesHapusBerkasKontrak($k->kd_karyawan, $k->kd_kontrak, $alasan, $actor);

        $this->catatRiwayatKaryawan(
            $k->kd_karyawan,
            'DIBATALKAN',
            'KONTRAK',
            $k->kd_kontrak,
            $sebelum,
            ['dibatalkan' => 'YA', 'kontrak_dibuka_kembali' => $dibukaKembali, 'berkas_dihapus' => $berkasDihapus],
            $this->hariIni(),
            $alasan,
            $actor,
        );

        $this->sinkron->sinkron($k->kd_karyawan);

        return ['kd_kontrak' => $k->kd_kontrak, 'dibuka_kembali' => $dibukaKembali, 'berkas_dihapus' => $berkasDihapus];
    }

    public function buat(string $kdKaryawan, array $d, $actor): array
    {
        return $this->transaksi('buatKontrak', fn() => [
            'message' => 'Kontrak berhasil dibuat',
            'data'    => $this->prosesBuat($kdKaryawan, $d, $actor),
        ], self::PESAN_UNIK);
    }

    public function perpanjang(string $kdKontrakLama, array $d, $actor): array
    {
        return $this->transaksi('perpanjangKontrak', fn() => [
            'message' => 'Kontrak berhasil diperpanjang',
            'data'    => $this->prosesPerpanjang($kdKontrakLama, $d, $actor),
        ], self::PESAN_UNIK);
    }

    public function angkatTetap(string $kdKaryawan, array $d, $actor): array
    {
        return $this->transaksi('angkatTetap', fn() => [
            'message' => 'Karyawan berhasil diangkat menjadi karyawan tetap',
            'data'    => $this->prosesAngkatTetap($kdKaryawan, $d, $actor),
        ], self::PESAN_UNIK);
    }

    public function akhiri(string $kdKontrak, array $d, $actor): array
    {
        return $this->transaksi('akhiriKontrak', fn() => [
            'message' => 'Kontrak berhasil diakhiri',
            'data'    => $this->prosesAkhiri($kdKontrak, $d, $actor),
        ]);
    }

    public function batalkan(string $kdKontrak, ?string $alasan, $actor): array
    {
        return $this->transaksi('batalkanKontrak', fn() => [
            'message' => 'Kontrak berhasil dibatalkan',
            'data'    => $this->prosesBatalkan($kdKontrak, $alasan, $actor),
        ]);
    }

    public function riwayat(string $kdKaryawan): array
    {
        $hariIni = $this->hariIni();

        return KaryawanKontrak::with([
            'perusahaan:kd_perusahaan,nama',
            'jenis:kd_jenis_kontrak,kode,nama,wajib_tanggal,wajib_dokumen',
        ])
            ->withCount(['dokumen as jumlah_dokumen' => fn($q) => $q->where('status', 'AKTIF')])
            ->where('kd_karyawan', $kdKaryawan)
            ->orderByDesc('tgl_efektif')
            ->get()
            ->map(fn($k) => $k->toArray() + [
                'status_tampil' => $this->statusPeriode($k->tgl_efektif, $k->tgl_selesai, $k->dibatalkan, $hariIni),
            ])
            ->all();
    }
}
