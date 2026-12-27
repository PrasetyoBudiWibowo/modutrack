<?php

namespace App\Service;

use App\Models\KaryawanKontrak;
use App\Models\KaryawanPenempatan;
use App\Models\MasterDepartemen;
use App\Models\MasterDivisi;
use App\Models\MasterJenisPenempatan;
use App\Models\MasterPerusahaan;
use App\Models\MasterJenisRiwayatKaryawan;
use App\Models\RiwayatKaryawan;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;
use Illuminate\Support\Facades\DB;

class KaryawanPenempatanService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanKaryawan, PeriodeKaryawan;

    /** Penanda (di kolom alasan) penempatan yang dibuat otomatis setelah mutasi sementara berakhir. */
    public const PENANDA_KEMBALI = 'KEMBALI OTOMATIS SETELAH MUTASI SEMENTARA';

    public function __construct(
        private KaryawanKontrakService $kontrak,
        private KaryawanSinkronService $sinkron,
    ) {}

    private function snapshot(KaryawanPenempatan|array $p): array
    {
        $a = is_array($p) ? $p : $p->getAttributes();

        return array_intersect_key($a, array_flip([
            'kd_perusahaan',
            'kd_divisi',
            'kd_departemen',
            'kd_jabatan',
            'kd_jenis_penempatan',
            'sifat',
            'nomor_sk',
            'tgl_sk',
            'tgl_mulai',
            'tgl_selesai',
        ]));
    }

    /**
     * Memeriksa kesesuaian perusahaan, divisi, departemen, dan jabatan.
     * Divisi diturunkan dari departemen bila departemen dipilih.
     *
     * @return array{kd_perusahaan:string,kd_divisi:?string,kd_departemen:?string,kd_jabatan:string,kd_jenis_penempatan:string}
     */
    private function validasiStruktur(array $d): array
    {
        $perusahaan = !empty($d['kd_perusahaan']) ? MasterPerusahaan::find($d['kd_perusahaan']) : null;
        $this->pastikan($perusahaan && $perusahaan->status === 'AKTIF', 'Perusahaan tidak ditemukan atau tidak aktif');

        $jenis = !empty($d['kd_jenis_penempatan']) ? MasterJenisPenempatan::find($d['kd_jenis_penempatan']) : null;
        $this->pastikan($jenis && $jenis->status === 'AKTIF', 'Jenis penempatan tidak ditemukan atau tidak aktif');

        $kdDivisi = $d['kd_divisi'] ?? null;
        $kdDept   = $d['kd_departemen'] ?? null;

        if ($kdDept) {
            $dept = MasterDepartemen::find($kdDept);
            $this->pastikan($dept && $dept->status === 'AKTIF', 'Departemen tidak ditemukan atau tidak aktif');
            $this->pastikan($dept->kd_perusahaan === $perusahaan->kd_perusahaan, 'Departemen bukan milik perusahaan yang dipilih');
            $this->pastikan(!$kdDivisi || $kdDivisi === $dept->kd_divisi, 'Departemen tidak berada di divisi yang dipilih');
            $kdDivisi = $dept->kd_divisi;
        }

        if ($kdDivisi) {
            $div = MasterDivisi::find($kdDivisi);
            $this->pastikan($div && $div->status === 'AKTIF', 'Divisi tidak ditemukan atau tidak aktif');
            $this->pastikan($div->kd_perusahaan === $perusahaan->kd_perusahaan, 'Divisi bukan milik perusahaan yang dipilih');
        }

        $jabatan = !empty($d['kd_jabatan'])
            ? DB::table('master_jabatan')->where('kd_jabatan', $d['kd_jabatan'])->first()
            : null;
        $this->pastikan($jabatan && $jabatan->status === 'AKTIF', 'Jabatan tidak ditemukan atau tidak aktif');
        $this->pastikan($jabatan->kd_perusahaan === $perusahaan->kd_perusahaan, 'Jabatan bukan milik perusahaan yang dipilih');

        // Jabatan yang terikat ke departemen atau divisi hanya boleh dipakai di sana (jabatan umum bebas)
        if (!empty($jabatan->kd_departemen)) {
            $this->pastikan(
                $kdDept === $jabatan->kd_departemen,
                'Jabatan ini milik departemen lain. Pilih departemen yang sesuai dengan jabatannya',
            );
        } elseif (!empty($jabatan->kd_divisi)) {
            $this->pastikan(
                $kdDivisi === $jabatan->kd_divisi,
                'Jabatan ini milik divisi lain. Pilih divisi yang sesuai dengan jabatannya',
            );
        }

        return [
            'kd_perusahaan'       => $perusahaan->kd_perusahaan,
            'kd_divisi'           => $kdDivisi,
            'kd_departemen'       => $kdDept,
            'kd_jabatan'          => $jabatan->kd_jabatan,
            'kd_jenis_penempatan' => $jenis->kd_jenis_penempatan,
        ];
    }

    private function pastikanAdaKontrak(string $kdKaryawan, string $kdPerusahaan, string $mulai): KaryawanKontrak
    {
        $kontrak = KaryawanKontrak::where('kd_karyawan', $kdKaryawan)
            ->where('kd_perusahaan', $kdPerusahaan)
            ->where('dibatalkan', 'TIDAK')
            ->where('tgl_efektif', '<=', $mulai)
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $mulai))
            ->orderByDesc('tgl_efektif')
            ->first();

        $this->pastikan($kontrak, 'Karyawan belum punya kontrak di perusahaan ini pada tanggal tersebut. Buat kontraknya lebih dulu');

        return $kontrak;
    }

    private function peringatanMelewatiKontrak(KaryawanKontrak $kontrak, ?string $selesai): array
    {
        if ($kontrak->tgl_selesai === null) {
            return [];
        }

        if ($selesai !== null && $selesai <= $kontrak->tgl_selesai) {
            return [];
        }

        return ['Penempatan melewati masa kontrak yang berakhir pada ' . $kontrak->tgl_selesai . '. Perpanjang kontraknya sebelum tanggal itu atau isi tanggal selesai penempatan'];
    }

    private function ambilTanggal(array $d): array
    {
        $mulai   = $d['tgl_mulai'] ?? null;
        $selesai = ($d['tgl_selesai'] ?? null) ?: null;

        $this->pastikan($this->tanggalValid($mulai), 'Tanggal mulai wajib diisi dan harus valid');
        $this->pastikan($selesai === null || $this->tanggalValid($selesai), 'Tanggal selesai tidak valid');
        $this->pastikan($selesai === null || $selesai >= $mulai, 'Tanggal selesai tidak boleh sebelum tanggal mulai');

        if (!empty($d['tgl_sk'])) {
            $this->pastikan($this->tanggalValid($d['tgl_sk']), 'Tanggal SK tidak valid');
        }

        return [$mulai, $selesai];
    }

    private function utamaBentrok(string $kdKaryawan, string $mulai, ?string $selesai, ?string $kecuali = null)
    {
        return KaryawanPenempatan::where('kd_karyawan', $kdKaryawan)
            ->where('sifat', 'UTAMA')
            ->where('dibatalkan', 'TIDAK')
            ->when($kecuali, fn($q) => $q->where('kd_penempatan', '!=', $kecuali))
            ->where('tgl_mulai', '<=', $selesai ?? '9999-12-31')
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $mulai))
            ->first();
    }

    private function simpan(string $kdKaryawan, array $struktur, array $d, string $mulai, ?string $selesai, string $sifat, $actor, string $kodeRiwayat = 'PENEMPATAN_BARU', ?array $lama = null): string
    {
        $d = $this->bersihkanTeks($d, [], ['nomor_sk', 'alasan']);

        $kd = $this->nextCode(KaryawanPenempatan::class, 'kd_penempatan', 'PNP');

        $data = $struktur + [
            'kd_penempatan' => $kd,
            'kd_karyawan'   => $kdKaryawan,
            'sifat'         => $sifat,
            'nomor_sk'      => $d['nomor_sk'] ?? null,
            'tgl_sk'        => ($d['tgl_sk'] ?? null) ?: null,
            'tgl_mulai'     => $mulai,
            'tgl_selesai'   => $selesai,
            'alasan'        => $d['alasan'] ?? null,
            'dibatalkan'    => 'TIDAK',
        ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields();

        KaryawanPenempatan::create($data);

        $this->catatRiwayatKaryawan($kdKaryawan, $kodeRiwayat, 'PENEMPATAN', $kd, $lama, $this->snapshot($data), $mulai, $d['alasan'] ?? null, $actor);

        return $kd;
    }

    private function peringatanAtasan(string $kdKaryawan): array
    {
        return \App\Models\KaryawanAtasan::where('kd_karyawan', $kdKaryawan)->where('dibatalkan', 'TIDAK')->whereNull('tgl_selesai')->exists()
            ? ['Penempatan berubah. Periksa kembali apakah atasan langsung masih sesuai']
            : [];
    }

    public function prosesTempatkan(string $kdKaryawan, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kdKaryawan);

        [$mulai, $selesai] = $this->ambilTanggal($d);

        $sifat = strtoupper((string) ($d['sifat'] ?? 'UTAMA'));
        $this->pastikan(in_array($sifat, ['UTAMA', 'TAMBAHAN'], true), 'Sifat penempatan harus UTAMA atau TAMBAHAN');

        $struktur = $this->validasiStruktur($d);

        $peringatan = [];

        if ($sifat === 'UTAMA') {
            $kontrak    = $this->pastikanAdaKontrak($kdKaryawan, $struktur['kd_perusahaan'], $mulai);
            $peringatan = $this->peringatanMelewatiKontrak($kontrak, $selesai);

            $bentrok = $this->utamaBentrok($kdKaryawan, $mulai, $selesai);
            $this->pastikan(!$bentrok, 'Karyawan sudah punya penempatan utama pada periode ini. Gunakan Mutasi untuk memindahkannya');
        }

        $kd = $this->simpan($kdKaryawan, $struktur, $d, $mulai, $selesai, $sifat, $actor);

        $this->sinkron->sinkron($kdKaryawan);

        return ['kd_penempatan' => $kd, 'peringatan' => array_merge($peringatan, $sifat === 'UTAMA' ? $this->peringatanAtasan($kdKaryawan) : [])];
    }

    public function prosesMutasi(string $kdKaryawan, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kdKaryawan);

        [$mulai, $selesai] = $this->ambilTanggal($d);
        $struktur = $this->validasiStruktur($d);

        $lama = KaryawanPenempatan::where('kd_karyawan', $kdKaryawan)
            ->where('sifat', 'UTAMA')
            ->where('dibatalkan', 'TIDAK')
            ->where('tgl_mulai', '<', $mulai)
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $mulai))
            ->lockForUpdate()
            ->first();

        $this->pastikan($lama, 'Tidak ada penempatan utama yang berjalan pada tanggal itu. Gunakan Penempatan Baru');
        $this->pastikan(
            $lama->kd_perusahaan === $struktur['kd_perusahaan'],
            'Mutasi hanya untuk perusahaan yang sama. Untuk pindah perusahaan gunakan Pindah Perusahaan',
        );

        $this->pastikanAdaKontrak($kdKaryawan, $struktur['kd_perusahaan'], $mulai);

        $akhirSemula = $lama->tgl_selesai;
        $sebelum     = $this->snapshot($lama);
        $lama->update(['tgl_selesai' => $this->geser($mulai, -1)]);

        $this->pastikan(!$this->utamaBentrok($kdKaryawan, $mulai, $selesai, $lama->kd_penempatan), 'Sudah ada penempatan utama lain pada periode ini');

        $kd = $this->simpan($kdKaryawan, $struktur, $d, $mulai, $selesai, 'UTAMA', $actor, 'PENEMPATAN_BARU', $sebelum);

        $peringatan = $this->peringatanAtasan($kdKaryawan);
        $kdKembali  = null;

        // Mutasi sementara: kembali otomatis ke penempatan semula (kecuali penempatan semula sudah berakhir lebih dulu)
        if ($selesai !== null && ($akhirSemula === null || $akhirSemula > $selesai)) {
            $mulaiKembali = $this->geser($selesai, 1);

            $this->pastikan(
                !$this->utamaBentrok($kdKaryawan, $mulaiKembali, $akhirSemula),
                'Sudah ada penempatan utama sesudah masa mutasi sementara. Kosongkan tanggal selesai atau pilih tanggal yang lebih awal',
            );

            $semula = array_intersect_key($sebelum, array_flip(['kd_perusahaan', 'kd_divisi', 'kd_departemen', 'kd_jabatan', 'kd_jenis_penempatan']));

            $kdKembali = $this->simpan($kdKaryawan, $semula, ['alasan' => self::PENANDA_KEMBALI], $mulaiKembali, $akhirSemula, 'UTAMA', $actor);

            array_unshift($peringatan, "Setelah mutasi sementara berakhir, karyawan kembali otomatis ke penempatan semula mulai $mulaiKembali");
        }

        $this->sinkron->sinkron($kdKaryawan);

        return [
            'kd_penempatan'         => $kd,
            'kd_penempatan_lama'    => $lama->kd_penempatan,
            'kd_penempatan_kembali' => $kdKembali,
            'peringatan'            => $peringatan,
        ];
    }

    public function prosesPindahPerusahaan(string $kdKaryawan, array $d, $actor): array
    {
        $this->ambilKaryawanTerkunci($kdKaryawan);

        $efektif = $d['tgl_efektif'] ?? null;
        $this->pastikan($this->tanggalValid($efektif), 'Tanggal efektif wajib diisi dan harus valid');

        $kontrakBaru = $d['kontrak'] ?? [];
        $penBaru     = $d['penempatan'] ?? [];

        $this->pastikan(
            ($kontrakBaru['kd_perusahaan'] ?? null) === ($penBaru['kd_perusahaan'] ?? '-'),
            'Perusahaan kontrak dan penempatan baru harus sama',
        );

        $akhirLama = $this->geser($efektif, -1);

        // 1. Tutup kontrak yang masih terbuka
        $kontrakTerbuka = KaryawanKontrak::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->whereNull('sebab_berakhir')
            ->orderByDesc('tgl_efektif')
            ->lockForUpdate()
            ->get();

        $this->pastikan($kontrakTerbuka->isNotEmpty(), 'Karyawan tidak punya kontrak yang berjalan. Gunakan Kontrak Baru dan Penempatan Baru');
        $this->pastikan(
            $kontrakTerbuka->first()->kd_perusahaan !== ($kontrakBaru['kd_perusahaan'] ?? null),
            'Perusahaan tujuan sama dengan perusahaan sekarang. Gunakan Mutasi',
        );

        foreach ($kontrakTerbuka as $k) {
            $this->kontrak->prosesAkhiri($k->kd_kontrak, [
                'tgl_selesai'    => $k->tgl_selesai !== null && $k->tgl_selesai < $akhirLama ? $k->tgl_selesai : $akhirLama,
                'sebab_berakhir' => 'MUTASI',
            ], $actor);
        }

        // 2. Tutup semua penempatan yang masih terbuka
        $penLama = KaryawanPenempatan::where('kd_karyawan', $kdKaryawan)
            ->where('dibatalkan', 'TIDAK')
            ->where(fn($q) => $q->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>', $akhirLama))
            ->lockForUpdate()
            ->get();

        foreach ($penLama as $p) {
            $this->pastikan($p->tgl_mulai <= $akhirLama, 'Ada penempatan yang baru mulai pada atau setelah tanggal efektif. Batalkan lebih dulu');
            $sebelum = $this->snapshot($p);
            $p->update(['tgl_selesai' => $akhirLama]);
            $this->catatRiwayatKaryawan($kdKaryawan, 'PENEMPATAN_DIAKHIRI', 'PENEMPATAN', $p->kd_penempatan, $sebelum, $this->snapshot($p->refresh()), $akhirLama, 'Pindah perusahaan', $actor);
        }

        // 3. Buat kontrak dan penempatan baru
        $kontrakBaru['tgl_mulai']   = $kontrakBaru['tgl_mulai'] ?? $efektif;
        $kontrakBaru['tgl_efektif'] = $efektif;
        $this->pastikan($kontrakBaru['tgl_mulai'] === $efektif, 'Kontrak baru harus dimulai pada tanggal efektif');

        $hasilKontrak = $this->kontrak->prosesBuat($kdKaryawan, $kontrakBaru, $actor);

        $penBaru['tgl_mulai'] = $efektif;
        $penBaru['sifat']     = 'UTAMA';
        $hasilPen = $this->prosesTempatkan($kdKaryawan, $penBaru, $actor);

        return [
            'kd_kontrak'    => $hasilKontrak['kd_kontrak'],
            'kd_penempatan' => $hasilPen['kd_penempatan'],
            'peringatan'    => array_merge(
                $hasilKontrak['peringatan'],
                ['Atasan lama tidak diubah otomatis. Tetapkan atasan di perusahaan baru'],
            ),
        ];
    }

    public function prosesTutup(string $kdPenempatan, ?string $tglSelesai, ?string $alasan, $actor): array
    {
        $p = KaryawanPenempatan::lockForUpdate()->find($kdPenempatan);
        $this->pastikan($p && $p->dibatalkan === 'TIDAK', 'Penempatan tidak ditemukan', 404);
        $this->ambilKaryawanTerkunci($p->kd_karyawan);

        $this->pastikan($this->tanggalValid($tglSelesai), 'Tanggal selesai wajib diisi dan harus valid');
        $this->pastikan($tglSelesai >= $p->tgl_mulai, 'Tanggal selesai tidak boleh sebelum tanggal mulai');
        $this->pastikan($p->tgl_selesai === null || $tglSelesai <= $p->tgl_selesai, 'Tanggal selesai tidak boleh melewati tanggal selesai semula');

        if ($p->sifat === 'UTAMA' && $p->tgl_selesai !== null) {
            $this->pastikan(
                !$this->cariKembali($p),
                'Penempatan ini berakhir lalu kembali otomatis ke penempatan semula. Untuk mengubahnya, batalkan mutasinya lalu buat ulang',
            );
        }

        $sebelum = $this->snapshot($p);
        $p->update(['tgl_selesai' => $tglSelesai]);

        $this->catatRiwayatKaryawan($p->kd_karyawan, 'PENEMPATAN_DIAKHIRI', 'PENEMPATAN', $p->kd_penempatan, $sebelum, $this->snapshot($p->refresh()), $tglSelesai, $alasan, $actor);

        $this->sinkron->sinkron($p->kd_karyawan);

        return ['kd_penempatan' => $p->kd_penempatan];
    }

    /** Penempatan "kembali otomatis" yang dibuat bersama mutasi sementara $p (bila ada dan belum dibatalkan). */
    private function cariKembali(KaryawanPenempatan $p)
    {
        if ($p->sifat !== 'UTAMA' || $p->tgl_selesai === null) {
            return null;
        }

        return KaryawanPenempatan::where('kd_karyawan', $p->kd_karyawan)
            ->where('sifat', 'UTAMA')
            ->where('dibatalkan', 'TIDAK')
            ->where('tgl_mulai', $this->geser($p->tgl_selesai, 1))
            ->where('alasan', self::PENANDA_KEMBALI)
            ->lockForUpdate()
            ->first();
    }

    private function akhirSebelumMutasi(KaryawanPenempatan $p, KaryawanPenempatan $lama): ?array
    {
        $jenis = MasterJenisRiwayatKaryawan::whereRaw('LOWER(kode) = ?', ['penempatan_baru'])->first();

        if (!$jenis) {
            return null;
        }

        $r = RiwayatKaryawan::where('kd_rujukan', $p->kd_penempatan)
            ->where('bagian', 'PENEMPATAN')
            ->where('kd_jenis_riwayat', $jenis->kd_jenis_riwayat)
            ->whereNotNull('nilai_lama')
            ->orderBy('kd_riwayat_karyawan')
            ->first();

        $asal = $r?->nilai_lama;

        if (is_string($asal)) {
            $asal = json_decode($asal, true);
        }

        if (!is_array($asal) || !array_key_exists('tgl_selesai', $asal)) {
            return null;
        }

        // Pastikan catatan itu memang milik penempatan sebelumnya yang sama
        if (($asal['tgl_mulai'] ?? null) !== $lama->tgl_mulai || ($asal['kd_jabatan'] ?? null) !== $lama->kd_jabatan) {
            return null;
        }

        return ['tgl' => $asal['tgl_selesai']];
    }

    public function prosesBatalkan(string $kdPenempatan, ?string $alasan, $actor): array
    {
        $p = KaryawanPenempatan::lockForUpdate()->find($kdPenempatan);
        $this->pastikan($p && $p->dibatalkan === 'TIDAK', 'Penempatan tidak ditemukan', 404);
        $this->ambilKaryawanTerkunci($p->kd_karyawan);

        $alasan = $this->bersihkanTeks(['a' => $alasan], [], ['a'])['a'];
        $this->pastikan($alasan !== null, 'Alasan pembatalan wajib diisi');
        $this->pastikan($p->alasan !== self::PENANDA_KEMBALI, 'Penempatan ini dibuat otomatis setelah mutasi sementara. Batalkan mutasi sementaranya, bukan penempatan ini');

        $sebelumnya = null;
        $kembali    = null;

        if ($p->sifat === 'UTAMA') {
            $sebelumnya = KaryawanPenempatan::where('kd_karyawan', $p->kd_karyawan)
                ->where('sifat', 'UTAMA')
                ->where('dibatalkan', 'TIDAK')
                ->where('tgl_selesai', $this->geser($p->tgl_mulai, -1))
                ->lockForUpdate()
                ->first();

            // Hanya dibuka kembali bila penempatan ini adalah penerus langsungnya (perusahaan sama = hasil mutasi)
            if ($sebelumnya && $sebelumnya->kd_perusahaan !== $p->kd_perusahaan) {
                $sebelumnya = null;
            }

            $kembali = $this->cariKembali($p);
        }

        $asli       = $sebelumnya ? $this->akhirSebelumMutasi($p, $sebelumnya) : null;
        $bukaSampai = $kembali ? $kembali->tgl_selesai : ($asli ? $asli['tgl'] : $p->tgl_selesai);
        $sebelum    = $this->snapshot($p);

        $p->update(['dibatalkan' => 'YA', 'alasan_batal' => $alasan]);

        if ($kembali) {
            $sebelumKembali = $this->snapshot($kembali);
            $kembali->update(['dibatalkan' => 'YA', 'alasan_batal' => 'DIBATALKAN OTOMATIS BERSAMA MUTASI SEMENTARA']);
            $this->catatRiwayatKaryawan($p->kd_karyawan, 'DIBATALKAN', 'PENEMPATAN', $kembali->kd_penempatan, $sebelumKembali, ['dibatalkan' => 'YA'], $this->hariIni(), 'Dibatalkan bersama mutasi sementara', $actor);
        }

        $dibuka = null;

        if ($sebelumnya) {
            $sebelumnya->update(['tgl_selesai' => $bukaSampai]);
            $dibuka = $sebelumnya->kd_penempatan;
        }

        $this->catatRiwayatKaryawan($p->kd_karyawan, 'DIBATALKAN', 'PENEMPATAN', $p->kd_penempatan, $sebelum, ['dibatalkan' => 'YA', 'penempatan_dibuka_kembali' => $dibuka], $this->hariIni(), $alasan, $actor);

        $this->sinkron->sinkron($p->kd_karyawan);

        return ['kd_penempatan' => $p->kd_penempatan, 'dibuka_kembali' => $dibuka, 'kembali_ikut_dibatalkan' => $kembali !== null];
    }

    public function tempatkan(string $kd, array $d, $actor): array
    {
        return $this->transaksi('tempatkanKaryawan', fn() => [
            'message' => 'Penempatan berhasil dibuat',
            'data'    => $this->prosesTempatkan($kd, $d, $actor),
        ]);
    }

    public function mutasi(string $kd, array $d, $actor): array
    {
        return $this->transaksi('mutasiKaryawan', fn() => [
            'message' => 'Mutasi berhasil dicatat',
            'data'    => $this->prosesMutasi($kd, $d, $actor),
        ]);
    }

    public function pindahPerusahaan(string $kd, array $d, $actor): array
    {
        return $this->transaksi('pindahPerusahaan', fn() => [
            'message' => 'Perpindahan perusahaan berhasil dicatat',
            'data'    => $this->prosesPindahPerusahaan($kd, $d, $actor),
        ], ['karyawan_kontrak_nomor_unique' => 'Nomor kontrak sudah dipakai di perusahaan ini']);
    }

    public function tutup(string $kdPenempatan, ?string $tglSelesai, ?string $alasan, $actor): array
    {
        return $this->transaksi('tutupPenempatan', fn() => [
            'message' => 'Penempatan berhasil diakhiri',
            'data'    => $this->prosesTutup($kdPenempatan, $tglSelesai, $alasan, $actor),
        ]);
    }

    public function batalkan(string $kdPenempatan, ?string $alasan, $actor): array
    {
        return $this->transaksi('batalkanPenempatan', fn() => [
            'message' => 'Penempatan berhasil dibatalkan',
            'data'    => $this->prosesBatalkan($kdPenempatan, $alasan, $actor),
        ]);
    }

    public function riwayat(string $kdKaryawan): array
    {
        $hariIni = $this->hariIni();

        return KaryawanPenempatan::with(['perusahaan:kd_perusahaan,nama', 'divisi:kd_divisi,nama_divisi', 'departemen:kd_departemen,nama_departemen', 'jabatan:kd_jabatan,nama_jabatan', 'jenis:kd_jenis_penempatan,kode,nama'])
            ->withCount(['dokumen as jumlah_dokumen' => fn($q) => $q->where('status', 'AKTIF')])
            ->where('kd_karyawan', $kdKaryawan)
            ->orderByDesc('tgl_mulai')
            ->get()
            ->map(fn($p) => $p->toArray() + [
                'status_tampil'    => $this->statusPeriode($p->tgl_mulai, $p->tgl_selesai, $p->dibatalkan, $hariIni),
                'kembali_otomatis' => $p->alasan === self::PENANDA_KEMBALI,
            ])
            ->all();
    }
}
