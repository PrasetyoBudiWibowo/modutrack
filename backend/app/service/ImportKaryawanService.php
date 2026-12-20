<?php

namespace App\Service;

use App\Service\Concerns\RunsInTransaction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;

class ImportKaryawanService
{
    use RunsInTransaction;

    public const NAMA_SHEET = 'Karyawan';
    public const MAKS_BARIS = 500;

    private const JENIS_PENEMPATAN_AWAL = 'JPN-SISTEM-0001';

    private const TEKS     = 'teks';
    private const TANGGAL  = 'tanggal';
    private const ANGKA    = 'angka';
    private const TELEPON  = 'telepon';
    private const KODE     = 'kode';

    private const KOLOM = [
        'nomor_induk'              => ['umum', 'nomor_induk', self::TEKS],
        'nama_lengkap'             => ['umum', 'nama_lengkap', self::TEKS],
        'nama_panggilan'           => ['umum', 'nama_panggilan', self::TEKS],
        'gelar_depan'              => ['umum', 'gelar_depan', self::TEKS],
        'gelar_belakang'           => ['umum', 'gelar_belakang', self::TEKS],
        'no_hp'                    => ['umum', 'no_hp', self::TELEPON],
        'tgl_masuk_pertama'        => ['umum', 'tgl_masuk_pertama', self::TANGGAL],
        'keterangan'               => ['umum', 'keterangan', self::TEKS],

        'jenis_kelamin'            => ['profil', 'jenis_kelamin', self::KODE],
        'tempat_lahir'             => ['profil', 'tempat_lahir', self::TEKS],
        'tgl_lahir'                => ['profil', 'tgl_lahir', self::TANGGAL],
        'agama'                    => ['profil', 'agama', self::TEKS],
        'status_pernikahan'        => ['profil', 'status_pernikahan', self::TEKS],
        'golongan_darah'           => ['profil', 'golongan_darah', self::KODE],
        'kewarganegaraan'          => ['profil', 'kewarganegaraan', self::TEKS],
        'email_pribadi'            => ['profil', 'email_pribadi', self::TEKS],

        'no_ktp'                   => ['identitas', 'no_ktp', self::ANGKA],
        'no_kk'                    => ['identitas', 'no_kk', self::ANGKA],
        'no_npwp'                  => ['identitas', 'no_npwp', self::ANGKA],
        'no_bpjs_kesehatan'        => ['identitas', 'no_bpjs_kesehatan', self::ANGKA],
        'no_bpjs_ketenagakerjaan'  => ['identitas', 'no_bpjs_ketenagakerjaan', self::ANGKA],
        'no_paspor'                => ['identitas', 'no_paspor', self::KODE],
        'masa_berlaku_paspor'      => ['identitas', 'masa_berlaku_paspor', self::TANGGAL],

        'kontrak_perusahaan'       => ['kontrak', 'kd_perusahaan', self::TEKS],
        'kontrak_jenis'            => ['kontrak', 'kd_jenis_kontrak', self::TEKS],
        'kontrak_tgl_mulai'        => ['kontrak', 'tgl_mulai', self::TANGGAL],
        'kontrak_tgl_selesai'      => ['kontrak', 'tgl_selesai', self::TANGGAL],
        'kontrak_tgl_pengangkatan' => ['kontrak', 'tgl_efektif', self::TANGGAL],
        'kontrak_tgl_bergabung'    => ['kontrak', 'tgl_bergabung', self::TANGGAL],
        'kontrak_nomor'            => ['kontrak', 'nomor_kontrak', self::TEKS],

        'tempat_perusahaan'        => ['penempatan', 'kd_perusahaan', self::TEKS],
        'tempat_divisi'            => ['penempatan', 'kd_divisi', self::TEKS],
        'tempat_departemen'        => ['penempatan', 'kd_departemen', self::TEKS],
        'tempat_jabatan'           => ['penempatan', 'kd_jabatan', self::TEKS],
        'tempat_tgl_mulai'         => ['penempatan', 'tgl_mulai', self::TANGGAL],
        'tempat_nomor_sk'          => ['penempatan', 'nomor_sk', self::TEKS],
    ];

    private ?array $hasilUji = null;
    private ?array $master = null;

    public function __construct(private DraftKaryawanService $draft) {}


    /**
     * Membaca sheet "Karyawan" apa adanya.
     *
     * @return array{judul:array<int,string>, baris:array<int,array<int,mixed>>} judul = baris 1;
     *         baris = nomor baris Excel => nilai sel per kolom (indeks 0, 1, 2, ...)
     */
    protected function bacaBaris(string $pathFile): array
    {
        $pembaca = IOFactory::createReader('Xlsx');
        $pembaca->setReadDataOnly(true);

        $this->pastikan(
            in_array(self::NAMA_SHEET, $pembaca->listWorksheetNames($pathFile), true),
            'Sheet "' . self::NAMA_SHEET . '" tidak ditemukan. Gunakan template impor karyawan tanpa mengganti nama sheet',
        );

        $pembaca->setLoadSheetsOnly([self::NAMA_SHEET]);

        $sheet  = $pembaca->load($pathFile)->getSheetByName(self::NAMA_SHEET);
        $semua  = $sheet->toArray(null, false, false, false);
        $judul  = array_map(fn($j) => trim((string) $j), $semua[0] ?? []);
        $baris  = [];

        foreach ($semua as $indeks => $sel) {
            if ($indeks > 0) {
                $baris[$indeks + 1] = $sel;
            }
        }

        return ['judul' => $judul, 'baris' => $baris];
    }

    /** Memetakan judul kolom ke posisinya. Urutan kolom bebas, tetapi namanya harus sama dengan template. */
    private function petaKolom(array $judulAsli): array
    {
        $judul = array_values(array_filter($judulAsli, fn($j) => $j !== ''));

        $this->pastikan(count($judul) > 0, 'File kosong. Isi data pada sheet "' . self::NAMA_SHEET . '"');

        $asing   = array_values(array_diff($judul, array_keys(self::KOLOM)));
        $hilang  = array_values(array_diff(array_keys(self::KOLOM), $judul));
        $kembar  = array_keys(array_filter(array_count_values($judul), fn($n) => $n > 1));

        $this->pastikan(
            !$asing && !$hilang && !$kembar,
            'Judul kolom tidak sesuai template'
                . ($hilang ? '. Kolom hilang: ' . implode(', ', array_slice($hilang, 0, 6)) . (count($hilang) > 6 ? ', ...' : '') : '')
                . ($asing ? '. Kolom tidak dikenal: ' . implode(', ', array_slice($asing, 0, 6)) : '')
                . ($kembar ? '. Kolom ganda: ' . implode(', ', $kembar) : '')
                . '. Gunakan template impor karyawan tanpa mengubah baris judul',
        );

        $peta = [];
        foreach ($judulAsli as $posisi => $nama) {
            if (trim((string) $nama) !== '') {
                $peta[$posisi] = trim((string) $nama);
            }
        }

        return $peta;
    }

    // ================================================================ mencocokkan nama dengan master

    /** Master untuk mencocokkan nama (dimuat sekali per proses). Dipisahkan agar bisa diganti saat pengujian. */
    protected function muatMaster(): array
    {
        $ambil = fn(string $tabel, array $kolom, bool $aktif = true) => DB::table($tabel)
            ->when($aktif, fn($q) => $q->where('status', 'AKTIF'))
            ->get($kolom)->map(fn($r) => (array) $r)->all();

        return [
            'perusahaan'  => $ambil('master_perusahaan', ['kd_perusahaan', 'nama', 'singkatan']),
            'jenis'       => $ambil('master_jenis_kontrak', ['kd_jenis_kontrak', 'kode', 'nama'], false),
            'divisi'      => $ambil('master_divisi', ['kd_divisi', 'kd_perusahaan', 'kode', 'nama_divisi']),
            'departemen'  => $ambil('master_departemen', ['kd_departemen', 'kd_perusahaan', 'kd_divisi', 'nama_departemen']),
            'jabatan'     => $ambil('master_jabatan', ['kd_jabatan', 'kd_perusahaan', 'kd_divisi', 'kd_departemen', 'nama_jabatan']),
        ];
    }

    private function master(): array
    {
        return $this->master ??= $this->muatMaster();
    }

    /** Huruf besar, spasi rapi: "  Cabang   Jakarta " dan "CABANG JAKARTA" dianggap sama. */
    private function kunciNama(?string $teks): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $teks)), 'UTF-8');
    }

    /** Semua isi master yang namanya (atau kodenya) cocok dengan isian di Excel. */
    private function cocok(array $daftar, string $nilai, array $kolom): array
    {
        $k = $this->kunciNama($nilai);

        return array_values(array_filter($daftar, function ($r) use ($k, $kolom) {
            foreach ($kolom as $c) {
                if (($r[$c] ?? null) !== null && $this->kunciNama($r[$c]) === $k) {
                    return true;
                }
            }

            return false;
        }));
    }

    /** Mencari tepat satu isi master. Bila tidak ketemu atau ganda, galatnya dicatat dan hasilnya null. */
    private function satu(array $daftar, ?string $nilai, array $kolom, string $label, array &$pesan, string $di = '', string $saranGanda = ''): ?array
    {
        if ($nilai === null) {
            return null;
        }

        $h = $this->cocok($daftar, $nilai, $kolom);

        if (count($h) === 1) {
            return $h[0];
        }

        $pesan[] = count($h) === 0
            ? "$label \"$nilai\" tidak ditemukan" . ($di !== '' ? " di $di" : '') . '. Tulis persis seperti pada sheet Referensi'
            : "$label \"$nilai\" ditemukan lebih dari satu kali" . ($di !== '' ? " di $di" : '') . ($saranGanda !== '' ? '. ' . $saranGanda : '');

        return null;
    }

    /**
     * Mengubah nama pada Excel menjadi kode master. Divisi, departemen, dan jabatan dicari di dalam perusahaan
     * penempatannya, sehingga nama yang sama di perusahaan lain tidak tertukar. Kode yang ditulis langsung
     * tetap diterima. Mengembalikan nama perusahaan dan jenis kontrak untuk ringkasan.
     *
     * @return array{perusahaan:?string, jenis:?string}
     */
    private function terjemahkan(array &$data, array &$pesan): array
    {
        $m = $this->master();

        $prsKontrak = $this->satu(
            $m['perusahaan'],
            $data['kontrak']['kd_perusahaan'] ?? null,
            ['kd_perusahaan', 'nama', 'singkatan'],
            'Perusahaan pada kontrak',
            $pesan
        );
        $jenis      = $this->satu(
            $m['jenis'],
            $data['kontrak']['kd_jenis_kontrak'] ?? null,
            ['kd_jenis_kontrak', 'kode', 'nama'],
            'Jenis kontrak',
            $pesan
        );

        if ($prsKontrak) {
            $data['kontrak']['kd_perusahaan'] = $prsKontrak['kd_perusahaan'];
        }
        if ($jenis) {
            $data['kontrak']['kd_jenis_kontrak'] = $jenis['kd_jenis_kontrak'];
        }

        if (!empty($data['penempatan'])) {
            $pn = &$data['penempatan'];

            $prs = isset($pn['kd_perusahaan'])
                ? $this->satu($m['perusahaan'], $pn['kd_perusahaan'], ['kd_perusahaan', 'nama', 'singkatan'], 'Perusahaan penempatan', $pesan)
                : $prsKontrak;

            if ($prs) {
                $pn['kd_perusahaan'] = $prs['kd_perusahaan'];
                $di = $prs['nama'];

                $div = null;
                if (isset($pn['kd_divisi'])) {
                    $div = $this->satu(
                        array_filter($m['divisi'], fn($r) => $r['kd_perusahaan'] === $prs['kd_perusahaan']),
                        $pn['kd_divisi'],
                        ['kd_divisi', 'nama_divisi', 'kode'],
                        'Divisi',
                        $pesan,
                        $di,
                    );
                    if ($div) {
                        $pn['kd_divisi'] = $div['kd_divisi'];
                    }
                }

                $dept = null;
                if (isset($pn['kd_departemen'])) {
                    $dept = $this->satu(
                        array_filter($m['departemen'], fn($r) => $r['kd_perusahaan'] === $prs['kd_perusahaan']
                            && (!$div || $r['kd_divisi'] === $div['kd_divisi'])),
                        $pn['kd_departemen'],
                        ['kd_departemen', 'nama_departemen'],
                        'Departemen',
                        $pesan,
                        $di,
                        'Isi juga kolom tempat_divisi agar departemen yang dimaksud jelas',
                    );
                    if ($dept) {
                        $pn['kd_departemen'] = $dept['kd_departemen'];
                    }
                }

                if (isset($pn['kd_jabatan'])) {
                    $kandidat = array_values(array_filter($m['jabatan'], fn($r) => $r['kd_perusahaan'] === $prs['kd_perusahaan']));
                    $h        = $this->cocok($kandidat, $pn['kd_jabatan'], ['kd_jabatan', 'nama_jabatan']);

                    // Nama jabatan yang sama bisa ada di beberapa divisi/departemen: persempit menurut isian penempatan
                    if (count($h) > 1 && $dept) {
                        $h = array_values(array_filter($h, fn($r) => $r['kd_departemen'] === $dept['kd_departemen']));
                    }
                    if (count($h) > 1 && $div) {
                        $h = array_values(array_filter($h, fn($r) => $r['kd_divisi'] === $div['kd_divisi']));
                    }

                    if (count($h) === 1) {
                        $pn['kd_jabatan'] = $h[0]['kd_jabatan'];
                    } else {
                        $pesan[] = 'Jabatan "' . $pn['kd_jabatan'] . '" '
                            . (count($h) === 0 ? "tidak ditemukan di $di. Tulis persis seperti pada sheet Referensi"
                                : "ditemukan lebih dari satu kali di $di. Isi juga kolom tempat_divisi dan tempat_departemen");
                    }
                }
            }
            unset($pn);
        }

        return ['perusahaan' => $prsKontrak['nama'] ?? null, 'jenis' => $jenis['nama'] ?? null];
    }

    // ================================================================ menyiapkan baris

    private function nilaiTeks(mixed $nilai, ?string &$galat): ?string
    {
        if ($nilai === null) {
            return null;
        }

        if (is_bool($nilai)) {
            $galat = 'berisi nilai yang tidak valid';

            return null;
        }

        if (is_int($nilai) || is_float($nilai)) {
            // angka panjang yang disimpan sebagai angka sudah kehilangan digit di Excel
            if (abs((float) $nilai) >= 1e15) {
                $galat = 'tersimpan sebagai angka sehingga digitnya bisa berubah. Ubah format sel menjadi Teks lalu ketik ulang';

                return null;
            }

            $nilai = is_float($nilai) && floor($nilai) === $nilai ? sprintf('%.0f', $nilai) : (string) $nilai;
        }

        $teks = trim(preg_replace('/\s+/u', ' ', (string) $nilai));

        return $teks === '' ? null : $teks;
    }

    private function nilaiTanggal(mixed $nilai, ?string &$galat): ?string
    {
        if ($nilai === null || (is_string($nilai) && trim($nilai) === '')) {
            return null;
        }

        if (is_int($nilai) || is_float($nilai)) {
            // sel berformat tanggal di Excel terbaca sebagai nomor seri
            if ($nilai < 1 || $nilai > 2958465) {
                $galat = 'bukan tanggal yang valid. Tulis dengan format YYYY-MM-DD';

                return null;
            }

            return TanggalExcel::excelToDateTimeObject($nilai)->format('Y-m-d');
        }

        $teks = trim((string) $nilai);
        $tgl  = \DateTimeImmutable::createFromFormat('!Y-m-d', $teks);
        $err  = \DateTimeImmutable::getLastErrors();

        if (!$tgl || ($err && ($err['warning_count'] > 0 || $err['error_count'] > 0)) || $tgl->format('Y-m-d') !== $teks) {
            $galat = 'bukan tanggal yang valid. Tulis dengan format YYYY-MM-DD, mis. 2026-12-01';

            return null;
        }

        return $teks;
    }

    /** Menormalkan satu sel menurut tipenya. $galat diisi bila isinya tidak bisa dipakai. */
    private function normalkan(mixed $nilai, string $tipe, ?string &$galat): ?string
    {
        if ($tipe === self::TANGGAL) {
            return $this->nilaiTanggal($nilai, $galat);
        }

        $teks = $this->nilaiTeks($nilai, $galat);

        if ($teks === null) {
            return null;
        }

        return match ($tipe) {
            self::ANGKA   => preg_replace('/\D+/', '', $teks) ?: null,
            self::TELEPON => (str_starts_with($teks, '+') ? '+' : '') . preg_replace('/\D+/', '', $teks),
            self::KODE    => mb_strtoupper(str_replace(' ', '', $teks), 'UTF-8'),
            default       => $teks,
        };
    }

    /**
     * Mengubah baris Excel menjadi isian berbentuk draft, sekaligus menandai galat bentuk (mis. format tanggal).
     *
     * @return array{baris:int, data:array, pesan:array, ringkas:array}
     */
    private function siapkanBaris(int $nomorBaris, array $sel, array $peta): array
    {
        $data  = ['umum' => [], 'profil' => [], 'identitas' => [], 'kontrak' => [], 'penempatan' => []];
        $nilai = [];
        $pesan = [];

        foreach ($peta as $posisi => $kolom) {
            [$bagian, $isian, $tipe] = self::KOLOM[$kolom];

            $galat = null;
            $v     = $this->normalkan($sel[$posisi] ?? null, $tipe, $galat);

            if ($galat !== null) {
                $pesan[] = "Kolom $kolom $galat";
            }

            $nilai[$kolom] = $v;

            if ($v !== null) {
                $data[$bagian][$isian] = $v;
            }
        }

        $nama = $this->terjemahkan($data, $pesan);

        // Penempatan opsional. Bila ada yang diisi: perusahaan ikut kontrak dan jenisnya selalu "Penempatan awal"
        if ($data['penempatan']) {
            $data['penempatan']['kd_perusahaan']       ??= $data['kontrak']['kd_perusahaan'] ?? null;
            $data['penempatan']['kd_jenis_penempatan']   = self::JENIS_PENEMPATAN_AWAL;

            $data['penempatan'] = array_filter($data['penempatan'], fn($x) => $x !== null);
        }

        return [
            'baris'      => $nomorBaris,
            'data'       => $data,
            'pesan'      => $pesan,
            'peringatan' => [],
            'ringkas'    => [
                'nomor_induk'      => $nilai['nomor_induk'] ?? null,
                'nama_lengkap'     => $nilai['nama_lengkap'] ?? null,
                'kd_perusahaan'    => $nama['perusahaan'] ?? ($nilai['kontrak_perusahaan'] ?? null),
                'kd_jenis_kontrak' => $nama['jenis'] ?? ($nilai['kontrak_jenis'] ?? null),
            ],
            'kunci' => [
                'nomor_induk'   => isset($nilai['nomor_induk']) ? mb_strtolower($nilai['nomor_induk'], 'UTF-8') : null,
                'no_ktp'        => $nilai['no_ktp'] ?? null,
                'nomor_kontrak' => isset($nilai['kontrak_nomor'], $data['kontrak']['kd_perusahaan'])
                    ? $data['kontrak']['kd_perusahaan'] . '|' . mb_strtolower($nilai['kontrak_nomor'], 'UTF-8') : null,
            ],
        ];
    }

    /** Data yang kembar di dalam file yang sama. Yang kembar dengan database diperiksa oleh alur simpan. */
    private function tandaiKembar(array &$daftar): void
    {
        $label = [
            'nomor_induk'   => 'Nomor induk',
            'no_ktp'        => 'Nomor KTP',
            'nomor_kontrak' => 'Nomor kontrak',
        ];

        $pertama = [];

        foreach ($daftar as $i => $b) {
            foreach ($label as $kunci => $nama) {
                $v = $b['kunci'][$kunci];

                if ($v === null) {
                    continue;
                }

                if (isset($pertama[$kunci][$v])) {
                    $daftar[$i]['pesan'][] = "$nama kembar dengan baris " . $pertama[$kunci][$v];
                } else {
                    $pertama[$kunci][$v] = $b['baris'];
                }
            }
        }
    }

    // ================================================================ menjalankan

    private function pesanGalatBaris(\Throwable $e): string
    {
        if ($e instanceof \DomainException) {
            return $e->getMessage();
        }

        if ($e instanceof UniqueConstraintViolationException) {
            foreach (DraftKaryawanService::PESAN_UNIK as $fragmen => $pesan) {
                if (str_contains($e->getMessage(), $fragmen)) {
                    return $pesan;
                }
            }
        }

        Log::error('Impor karyawan, baris gagal: ' . $e->getMessage());

        return 'Terjadi kesalahan saat memproses baris ini';
    }

    /**
     * Menjalankan alur simpan untuk setiap baris, masing-masing dalam savepoint sendiri sehingga satu
     * baris yang gagal tidak menggagalkan pemeriksaan baris lainnya. HARUS dipanggil di dalam transaksi.
     */
    private function jalankanBaris(array $daftar, $actor): array
    {
        foreach ($daftar as $i => $b) {
            if ($b['pesan']) {
                continue;   // sudah salah bentuk, nama tidak dikenal, atau kembar di dalam file
            }

            try {
                $h = DB::transaction(fn() => $this->draft->prosesData($b['data'], $actor));

                $daftar[$i]['kd_karyawan'] = $h['kd_karyawan'];
                $daftar[$i]['peringatan']  = array_values(array_unique($h['peringatan'] ?? []));
            } catch (\Throwable $e) {
                $daftar[$i]['pesan'][] = $this->pesanGalatBaris($e);
            }
        }

        return $daftar;
    }

    private function ringkasan(array $daftar): array
    {
        $rows = array_map(function ($b) {
            return $b['ringkas'] + [
                'baris'       => $b['baris'],
                'valid'       => count($b['pesan']) === 0,
                'pesan'       => $b['pesan'],
                'peringatan'  => $b['peringatan'],
                'kd_karyawan' => $b['kd_karyawan'] ?? null,
            ];
        }, $daftar);

        $valid      = array_values(array_filter($rows, fn($r) => $r['valid']));
        $perJumlah  = function (string $kunci) use ($valid): array {
            $hasil = [];
            foreach ($valid as $r) {
                $k          = $r[$kunci] ?? '-';
                $hasil[$k]  = ($hasil[$k] ?? 0) + 1;
            }
            ksort($hasil);

            return $hasil;
        };

        return [
            'total'             => count($rows),
            'valid'             => count($valid),
            'invalid'           => count($rows) - count($valid),
            'per_perusahaan'    => $perJumlah('kd_perusahaan'),
            'per_jenis_kontrak' => $perJumlah('kd_jenis_kontrak'),
            'rows'              => $rows,
        ];
    }

    /** Membaca dan menyiapkan semua baris. Melempar DomainException bila file tidak layak diproses. */
    private function siapkan(string $pathFile): array
    {
        try {
            $isi = $this->bacaBaris($pathFile);
        } catch (\DomainException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Impor karyawan, file tidak terbaca: ' . $e->getMessage());

            $this->gagal('File tidak dapat dibaca. Pastikan file berformat .xlsx dan sesuai template');
        }

        $peta   = $this->petaKolom($isi['judul']);
        $daftar = [];

        foreach ($isi['baris'] as $nomor => $sel) {
            $terisi = array_filter($sel, fn($v) => $v !== null && !(is_string($v) && trim($v) === ''));

            if ($terisi) {
                $daftar[] = $this->siapkanBaris((int) $nomor, $sel, $peta);
            }
        }

        $this->pastikan(count($daftar) > 0, 'File tidak berisi data karyawan');
        $this->pastikan(
            count($daftar) <= self::MAKS_BARIS,
            'Maksimal ' . self::MAKS_BARIS . ' baris per file. File ini berisi ' . count($daftar) . ' baris',
        );

        $this->tandaiKembar($daftar);

        return $daftar;
    }

    /**
     * Memeriksa seluruh file dengan menjalankan alur simpan lalu MEMBATALKANNYA. Tidak ada data yang berubah.
     * Selalu berstatus true bila file terbaca; baris yang bermasalah ada di data.rows.
     */
    public function periksa(string $pathFile, $actor): array
    {
        return $this->jalankan($pathFile, $actor, false);
    }

    /** Menyimpan semua baris dalam satu transaksi. Satu baris saja yang salah berarti tidak ada yang tersimpan. */
    public function simpan(string $pathFile, $actor): array
    {
        return $this->jalankan($pathFile, $actor, true);
    }

    private function jalankan(string $pathFile, $actor, bool $simpan): array
    {
        $this->hasilUji = null;
        $this->master   = null;

        $hasil = $this->transaksi('imporKaryawan', function () use ($pathFile, $actor, $simpan) {
            $daftar = $this->jalankanBaris($this->siapkan($pathFile), $actor);
            $ring   = $this->ringkasan($daftar);

            if ($simpan && $ring['invalid'] === 0) {
                Log::info('Impor karyawan oleh ' . $actor->user_name . ': ' . $ring['total'] . ' karyawan disimpan');

                return ['message' => $ring['total'] . ' karyawan berhasil diimpor', 'data' => $ring];
            }

            // Penanda khusus: melempar agar transaksi dibatalkan. Kode 200 tidak dipakai galat sungguhan.
            $this->hasilUji = $ring;

            throw new \DomainException('Dibatalkan', 200);
        }, DraftKaryawanService::PESAN_UNIK);

        if (!$hasil['status'] && ($hasil['code'] ?? 0) === 200 && $this->hasilUji !== null) {
            $ring = $this->hasilUji;

            if ($simpan) {
                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => $ring['invalid'] . ' dari ' . $ring['total'] . ' baris bermasalah. Tidak ada data yang disimpan. Perbaiki file lalu unggah ulang',
                    'errors'  => $ring,
                ];
            }

            return [
                'status'  => true,
                'message' => $ring['invalid'] === 0
                    ? 'Semua ' . $ring['total'] . ' baris lolos pemeriksaan dan siap disimpan'
                    : $ring['invalid'] . ' dari ' . $ring['total'] . ' baris bermasalah',
                'data'    => $ring,
            ];
        }

        return $hasil;
    }
}
