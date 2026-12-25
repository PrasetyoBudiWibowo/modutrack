<?php

namespace App\Service;

use App\Models\DraftKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DraftKaryawanService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, PeriodeKaryawan;

    private const MAKS_DRAFT_AKTIF = 20;
    private const MAKS_BYTE        = 262144;   // 256 KB
    private const MAKS_BARIS       = 50;
    private const MAKS_TEKS        = 5000;

    private const TUNGGAL = [
        'umum' => 'Data karyawan',
        'profil' => 'Profil',
        'identitas' => 'Identitas',
        'kontrak' => 'Kontrak',
        'penempatan' => 'Penempatan',
        'atasan' => 'Atasan',
    ];

    private const BERULANG = [
        'alamat' => 'Alamat',
        'keluarga' => 'Data keluarga',
        'rekening' => 'Rekening',
        'pendidikan' => 'Pendidikan',
        'pengalaman' => 'Pengalaman kerja',
    ];

    public const PESAN_UNIK = [
        'master_karyawan_nomor_induk_unique'    => 'Nomor induk sudah dipakai',
        'karyawan_identitas_no_ktp_hash_unique' => 'Nomor KTP sudah terdaftar pada karyawan lain',
        'karyawan_kontrak_nomor_unique'         => 'Nomor kontrak sudah dipakai di perusahaan ini',
    ];

    private ?array $galat = null;

    private ?array $hasilUji = null;

    public function __construct(
        private KaryawanService $karyawan,
        private KaryawanRincianService $rincian,
        private KaryawanKontrakService $kontrak,
        private KaryawanPenempatanService $penempatan,
        private KaryawanAtasanService $atasan,
        private PengaturanHrdService $pengaturan,
        private BerkasKaryawanService $berkas,
    ) {}

    private function sekarang(): array
    {
        $n = now('Asia/Jakarta');

        return ['tgl_ubah' => $n->toDateString(), 'waktu_ubah' => $n->format('H:i:s')];
    }

    /** Draft milik pengguna ini. Draft orang lain dianggap tidak ada. */
    private function milik(string $kd, $actor, bool $kunci): DraftKaryawan
    {
        $draft = $kunci ? DraftKaryawan::lockForUpdate()->find($kd) : DraftKaryawan::find($kd);

        $this->pastikan($draft && $draft->kd_user === $actor->kd_user, 'Draft tidak ditemukan', 404);

        return $draft;
    }

    /** Draft yang masih dikerjakan. $versi diperiksa bila diberikan. */
    private function draftAktif(string $kd, $actor, ?int $versi = null): DraftKaryawan
    {
        $draft = $this->milik($kd, $actor, true);

        $this->pastikan($draft->status === 'DRAFT', 'Draft ini sudah ' . $this->namaStatus($draft->status) . ' dan tidak bisa diubah lagi', 409);

        if ($versi !== null) {
            $this->pastikan(
                $draft->versi === $versi,
                'Draft ini sudah diubah dari tab atau perangkat lain. Muat ulang untuk melihat versi terbaru',
                409,
            );
        }

        return $draft;
    }

    private function namaStatus(string $status): string
    {
        return match ($status) {
            'DISIMPAN'    => 'disimpan menjadi karyawan',
            'DIBUANG'     => 'dibuang',
            'KEDALUWARSA' => 'kedaluwarsa',
            default       => 'diproses',
        };
    }

    private function ringkas(DraftKaryawan $d): array
    {
        $kedaluwarsa = $d->status === 'DRAFT'
            ? (new \DateTimeImmutable($d->tgl_ubah))->modify('+' . $this->pengaturan->draftKaryawanRetensiHari() . ' day')->format('Y-m-d')
            : null;

        return [
            'kd_draft'         => $d->kd_draft,
            'judul'            => $d->judul,
            'langkah_terakhir' => $d->langkah_terakhir,
            'versi'            => $d->versi,
            'status'           => $d->status,
            'kd_karyawan'      => $d->kd_karyawan,
            'tgl_ubah'         => $d->tgl_ubah,
            'waktu_ubah'       => $d->waktu_ubah,
            'kedaluwarsa_pada' => $kedaluwarsa,
        ];
    }

    private function terisi(mixed $nilai): bool
    {
        return $nilai !== null && !(is_string($nilai) && trim($nilai) === '');
    }

    private function kosong(array $baris): bool
    {
        foreach ($baris as $v) {
            if ($v === null || $v === [] || (is_string($v) && trim($v) === '')) {
                continue;
            }

            return false;
        }

        return true;
    }

    private function periksaBentuk(array $data): array
    {
        $data = Arr::only($data, array_merge(array_keys(self::TUNGGAL), array_keys(self::BERULANG)));

        $datar = function (mixed $baris, string $label): void {
            $this->pastikan(is_array($baris), "$label tidak valid");

            foreach ($baris as $nilai) {
                $this->pastikan(
                    $nilai === null || is_scalar($nilai),
                    "$label berisi isian yang tidak valid",
                );
                $this->pastikan(
                    !is_string($nilai) || mb_strlen($nilai, 'UTF-8') <= self::MAKS_TEKS,
                    "$label berisi isian yang terlalu panjang",
                );
            }
        };

        foreach (self::TUNGGAL as $kunci => $label) {
            if (!array_key_exists($kunci, $data) || $data[$kunci] === null) {
                continue;
            }

            $datar($data[$kunci], $label);
        }

        foreach (self::BERULANG as $kunci => $label) {
            if (!array_key_exists($kunci, $data) || $data[$kunci] === null) {
                continue;
            }

            $this->pastikan(is_array($data[$kunci]) && array_is_list($data[$kunci]), "$label harus berupa daftar");
            $this->pastikan(count($data[$kunci]) <= self::MAKS_BARIS, "$label maksimal " . self::MAKS_BARIS . ' baris');

            foreach ($data[$kunci] as $baris) {
                $datar($baris, $label);
            }
        }

        $this->pastikan(
            strlen((string) json_encode($data, JSON_UNESCAPED_UNICODE)) <= self::MAKS_BYTE,
            'Isian terlalu besar untuk disimpan sebagai draft',
        );

        return $data;
    }

    private function judulDari(array $data): string
    {
        $nama = trim((string) ($data['umum']['nama_lengkap'] ?? ''));

        return $nama === '' ? 'Karyawan baru' : mb_substr($nama, 0, 150, 'UTF-8');
    }

    public function daftar($actor): array
    {
        return DraftKaryawan::where('kd_user', $actor->kd_user)
            ->where('status', 'DRAFT')
            ->orderBy('tgl_ubah', 'DESC')
            ->orderBy('waktu_ubah', 'DESC')
            ->get()
            ->map(fn($d) => $this->ringkas($d))
            ->values()
            ->all();
    }

    public function ambil(string $kd, $actor): ?array
    {
        $draft = DraftKaryawan::find($kd);

        if (!$draft || $draft->kd_user !== $actor->kd_user) {
            return null;
        }

        return $this->ringkas($draft) + ['data' => $draft->status === 'DRAFT' ? ($draft->data ?? []) : null];
    }

    public function buat($actor): array
    {
        return $this->transaksi('buatDraftKaryawan', function () use ($actor) {
            $aktif = DraftKaryawan::where('kd_user', $actor->kd_user)->where('status', 'DRAFT')->lockForUpdate()->get();

            $this->pastikan(
                count($aktif) < self::MAKS_DRAFT_AKTIF,
                'Draft yang sedang dikerjakan sudah ' . self::MAKS_DRAFT_AKTIF . '. Simpan atau buang beberapa draft dulu',
            );

            $kd = $this->nextCode(DraftKaryawan::class, 'kd_draft', 'DRF');

            $draft = DraftKaryawan::create([
                'kd_draft'         => $kd,
                'kd_user'          => $actor->kd_user,
                'judul'            => 'Karyawan baru',
                'data'             => [],
                'langkah_terakhir' => 1,
                'versi'            => 1,
                'status'           => 'DRAFT',
            ] + $this->sekarang() + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());

            return ['message' => 'Draft berhasil dibuat', 'data' => $this->ringkas($draft)];
        });
    }

    public function simpan(string $kd, array $data, int $versi, ?int $langkah, $actor): array
    {
        return $this->transaksi('simpanDraftKaryawan', function () use ($kd, $data, $versi, $langkah, $actor) {
            $draft = $this->draftAktif($kd, $actor, $versi);
            $data  = $this->periksaBentuk($data);

            $draft->update([
                'data'             => $data,
                'judul'            => $this->judulDari($data),
                'langkah_terakhir' => $langkah ?? $draft->langkah_terakhir,
                'versi'            => $draft->versi + 1,
            ] + $this->sekarang());

            return ['message' => 'Draft tersimpan', 'data' => $this->ringkas($draft)];
        });
    }

    public function buang(string $kd, $actor): array
    {
        $hasil = $this->transaksi('buangDraftKaryawan', function () use ($kd, $actor) {
            $draft = $this->draftAktif($kd, $actor);

            $draft->update(['status' => 'DIBUANG', 'data' => null, 'versi' => $draft->versi + 1] + $this->sekarang());

            return ['message' => 'Draft dibuang', 'data' => ['kd_draft' => $kd]];
        });

        if ($hasil['status']) {
            $this->berkas->bersihkanDraft($kd);   // foto yang sempat diunggah ikut dibuang
        }

        return $hasil;
    }

    public function bersihkanKedaluwarsa(): int
    {
        $batas = now('Asia/Jakarta')->subDays($this->pengaturan->draftKaryawanRetensiHari())->toDateString();

        $jumlah = DB::table('draft_karyawan')
            ->where('status', 'DRAFT')
            ->where('tgl_ubah', '<', $batas)
            ->update(['status' => 'KEDALUWARSA', 'data' => null]);

        // foto draft yang kedaluwarsa (dan sisa draft yang sudah dibuang atau disimpan) ikut dibersihkan
        $this->berkas->bersihkanBerkasDraftTidakAktif();

        return $jumlah;
    }

    private function bagian(string $kunci, ?int $indeks, \Closure $aksi): mixed
    {
        $this->galat = ['langkah' => $kunci, 'indeks' => $indeks];

        $label = self::TUNGGAL[$kunci] ?? self::BERULANG[$kunci];

        try {
            return $aksi();
        } catch (\DomainException $e) {
            throw new \DomainException(
                $label . ($indeks !== null ? ' #' . ($indeks + 1) : '') . ': ' . $e->getMessage(),
                $e->getCode(),
            );
        }
    }

    /** Hasil dari metode transaksi milik service lain (status false) dijadikan galat agar semuanya dibatalkan. */
    private function wajibBerhasil(array $hasil): array
    {
        $this->pastikan($hasil['status'], $hasil['message'] ?? 'Terjadi kesalahan', $hasil['code'] ?? 422);

        return $hasil['data'] ?? [];
    }

    /** Alur simpan untuk isi sebuah draft. HARUS dipanggil di dalam transaksi. */
    private function prosesSimpan(DraftKaryawan $draft, $actor): array
    {
        return $this->prosesData($draft->data ?? [], $actor);
    }

    /**
     * Alur penyimpanan sungguhan dari isian berbentuk draft (umum, profil, identitas, kontrak, penempatan, ...).
     * Dipakai bersama oleh "Simpan" draft dan impor Excel, sehingga aturannya hanya ada satu versi.
     * HARUS dipanggil di dalam transaksi.
     * Urutan: karyawan (data umum, profil, identitas) -> data berulang -> kontrak -> penempatan -> atasan.
     *
     * @return array{kd_karyawan:string,peringatan:array}
     */
    public function prosesData(array $data, $actor): array
    {
        $this->galat = null;
        $peringatan  = [];

        $kontrak = $data['kontrak'] ?? [];

        $pokok = array_merge($data['umum'] ?? [], $data['profil'] ?? [], $data['identitas'] ?? []);

        // Tanggal masuk pertama yang dikosongkan diisi dari kontrak awal: tanggal bergabung, lalu tanggal mulai/efektif
        if (!$this->terisi($pokok['tgl_masuk_pertama'] ?? null)) {
            foreach (['tgl_bergabung', 'tgl_mulai', 'tgl_efektif'] as $kolom) {
                if ($this->terisi($kontrak[$kolom] ?? null)) {
                    $pokok['tgl_masuk_pertama'] = $kontrak[$kolom];
                    break;
                }
            }
        }

        // pokok memuat tiga bagian sekaligus; galatnya ditunjuk ke langkah yang paling mungkin
        $hasil = $this->bagian('umum', null, fn() => $this->wajibBerhasil($this->karyawan->buat($pokok, $actor)));
        $kd    = $hasil['kd_karyawan'];

        foreach (array_keys(self::BERULANG) as $kunci) {
            foreach (($data[$kunci] ?? []) as $i => $baris) {
                if ($this->kosong($baris)) {
                    continue;   // baris kosong (sisa tombol "tambah baris") diabaikan
                }

                $this->bagian($kunci, $i, fn() => $this->rincian->prosesTambah($kunci, $kd, $baris, $actor));
            }
        }

        // Kontrak awal wajib: dari kontrak inilah status kerja karyawan dibuat
        $this->bagian('kontrak', null, function () use ($kontrak) {
            if ($this->kosong($kontrak)) {
                throw new \DomainException('Kontrak awal wajib diisi. Isi perusahaan, jenis kontrak, dan tanggalnya');
            }
        });

        $h = $this->bagian('kontrak', null, fn() => $this->kontrak->prosesBuat($kd, $kontrak, $actor));
        $peringatan = array_merge($peringatan, $h['peringatan'] ?? []);

        $penempatan = $data['penempatan'] ?? [];
        if (!$this->kosong($penempatan)) {
            $h = $this->bagian('penempatan', null, fn() => $this->penempatan->prosesTempatkan($kd, $penempatan, $actor));
            $peringatan = array_merge($peringatan, $h['peringatan'] ?? []);
        }

        $atasan = $data['atasan'] ?? [];
        if (!$this->kosong($atasan)) {
            $this->bagian('atasan', null, fn() => $this->atasan->prosesTetapkan($kd, $atasan, $actor));
        }

        return ['kd_karyawan' => $kd, 'peringatan' => $peringatan];
    }

    private function denganLokasi(array $hasil): array
    {
        if (!$hasil['status'] && $this->galat !== null) {
            $hasil['errors'] = $this->galat;
        }

        return $hasil;
    }

    public function periksa(string $kd, $actor): array
    {
        $this->galat    = null;
        $this->hasilUji = null;

        $hasil = $this->transaksi('periksaDraftKaryawan', function () use ($kd, $actor) {
            $draft = $this->draftAktif($kd, $actor);

            $this->hasilUji = $this->prosesSimpan($draft, $actor);

            // Penanda khusus: melempar agar transaksi dibatalkan. Kode 200 tidak dipakai galat sungguhan.
            throw new \DomainException('Lolos pemeriksaan', 200);
        }, self::PESAN_UNIK);

        if (!$hasil['status'] && ($hasil['code'] ?? 0) === 200 && $this->hasilUji !== null) {
            return [
                'status'  => true,
                'message' => 'Data lolos pemeriksaan dan siap disimpan',
                'data'    => ['peringatan' => $this->hasilUji['peringatan']],
            ];
        }

        return $this->denganLokasi($hasil);
    }

    /** Menyimpan draft menjadi karyawan, seluruhnya dalam satu transaksi. Gagal di mana pun berarti tidak ada yang tersimpan. */
    public function simpanFinal(string $kd, int $versi, $actor): array
    {
        $this->galat = null;
        $salinan     = [];

        $hasil = $this->transaksi('simpanFinalDraftKaryawan', function () use ($kd, $versi, $actor, &$salinan) {
            $draft = $this->draftAktif($kd, $actor, $versi);

            $r = $this->prosesSimpan($draft, $actor);

            // foto (bila ada) dipindah ke folder karyawan. Paling akhir, karena file tidak ikut dibatalkan oleh transaksi.
            $salinan = $this->berkas->pindahkanFotoDraft($kd, $r['kd_karyawan'], $actor);

            // isi draft dikosongkan: datanya sekarang ada di tabel karyawan
            $draft->update([
                'status'      => 'DISIMPAN',
                'kd_karyawan' => $r['kd_karyawan'],
                'data'        => null,
                'versi'       => $draft->versi + 1,
            ] + $this->sekarang());

            return [
                'message' => 'Karyawan berhasil disimpan',
                'data'    => ['kd_karyawan' => $r['kd_karyawan'], 'kd_draft' => $kd, 'peringatan' => $r['peringatan']],
            ];
        }, self::PESAN_UNIK);

        if ($hasil['status']) {
            $this->berkas->bersihkanDraft($kd);   // draft sudah jadi karyawan: foto sementara tidak diperlukan lagi
        } else {
            $this->berkas->buangSalinan($salinan);   // transaksi dibatalkan: salinan file tidak boleh tersisa
        }

        return $this->denganLokasi($hasil);
    }
}
