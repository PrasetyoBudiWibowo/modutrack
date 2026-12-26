<?php

namespace App\Service;

use App\Helper\PengolahGambar;
use App\Models\KaryawanDokumen;
use App\Models\KaryawanKontrak;
use App\Models\KaryawanPenempatan;
use App\Models\MasterKaryawan;
use App\Models\MasterKategoriBerkas;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\PeriodeKaryawan;
use App\Service\Concerns\RunsInTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class DokumenKaryawanService
{
    use BantuanKaryawan, GeneratesAuditData, PeriodeKaryawan, RunsInTransaction;

    private const KODE_FOTO    = 'PAS_FOTO';
    private const MENIT_TAUTAN = 30;
    private const MIME_GAMBAR  = ['image/jpeg', 'image/png'];
    private const MIME_PDF     = 'application/pdf';

    private function disk()
    {
        return Storage::disk(BerkasKaryawanService::DISK);
    }

    /** Batas ukuran dalam KB, dibaca dari config/berkas.php. */
    public function batas(): array
    {
        return [
            'gambar_kb' => (int) config('berkas.maks_gambar_kb', 5120),
            'pdf_kb'    => (int) config('berkas.maks_pdf_kb', 10240),
        ];
    }

    private function aman(string $teks): string
    {
        $bersih = preg_replace('/[^A-Za-z0-9_-]/', '', $teks) ?? '';

        $this->pastikan($bersih !== '', 'Kode tidak valid untuk nama folder', 500);

        return $bersih;
    }

    private function tautan(string $nama, array $parameter): string
    {
        // Dibulatkan ke kelipatan 30 menit supaya tautan yang sama dipakai sepanjang satu jendela (cache browser)
        $jendela = self::MENIT_TAUTAN * 60;
        $akhir   = (intdiv(time(), $jendela) + 2) * $jendela;

        return URL::temporarySignedRoute($nama, Carbon::createFromTimestamp($akhir), $parameter);
    }

    private function hapusFile(array $path): void
    {
        foreach (array_filter($path) as $p) {
            try {
                $this->disk()->delete($p);
            } catch (\Throwable $e) {
                Log::warning('Gagal menghapus file berkas: ' . $e->getMessage());
            }
        }
    }


    public function daftar(string $kd, bool $semua = false): array
    {
        if (!MasterKaryawan::where('kd_karyawan', $kd)->exists()) {
            return ['status' => false, 'code' => 404, 'message' => 'Karyawan tidak ditemukan'];
        }

        $kategori = MasterKategoriBerkas::where('status', 'AKTIF')
            ->whereRaw('UPPER(kode) <> ?', [self::KODE_FOTO])
            ->orderBy('nama')
            ->get(['kd_kategori_berkas', 'kode', 'nama', 'keterangan', 'sensitivitas', 'punya_kedaluwarsa', 'boleh_banyak'])
            ->toArray();

        $dokumen = KaryawanDokumen::with([
            'kategori:kd_kategori_berkas,kode,nama,sensitivitas',
            'kontrak:kd_kontrak,kd_jenis_kontrak,tgl_mulai,tgl_selesai,tgl_efektif',
            'kontrak.jenis:kd_jenis_kontrak,nama',
            'penempatan:kd_penempatan,kd_jenis_penempatan,tgl_mulai,tgl_selesai',
            'penempatan.jenis:kd_jenis_penempatan,nama',
        ])
            ->where('kd_karyawan', $kd)
            ->whereHas('kategori', fn($q) => $q->whereRaw('UPPER(kode) <> ?', [self::KODE_FOTO]))
            ->whereIn('status', $semua ? ['AKTIF', 'DIGANTI'] : ['AKTIF'])
            ->where('lokasi_file', 'AKTIF')
            ->orderBy('kd_kategori_berkas')
            ->orderByDesc('tgl_input')
            ->orderByDesc('waktu_input')
            ->orderByDesc('versi')
            ->get()
            ->map(fn(KaryawanDokumen $d) => $this->baris($d))
            ->values()
            ->all();

        return [
            'status'  => true,
            'message' => 'Berkas berhasil diambil',
            'data'    => ['kategori' => $kategori, 'berkas' => $dokumen, 'batas' => $this->batas()],
        ];
    }

    private function baris(KaryawanDokumen $d): array
    {
        $pdf = $d->mime === self::MIME_PDF;

        return [
            'kd_dokumen'         => $d->kd_dokumen,
            'kd_kategori_berkas' => $d->kd_kategori_berkas,
            'kategori_kode'      => $d->kategori?->kode,
            'kategori_nama'      => $d->kategori?->nama,
            'sensitivitas'       => $d->kategori?->sensitivitas,
            'judul'              => $d->judul,
            'nomor_dokumen'      => $d->nomor_dokumen,
            'nama_file_asli'     => $d->nama_file_asli,
            'mime'               => $d->mime,
            'jenis'              => $pdf ? 'pdf' : 'gambar',
            'ukuran_byte'        => (int) $d->ukuran_byte,
            'tgl_terbit'         => $d->tgl_terbit,
            'tgl_kedaluwarsa'    => $d->tgl_kedaluwarsa,
            'versi'              => (int) $d->versi,
            'status'             => $d->status,
            'kd_kontrak'         => $d->kd_kontrak,
            'kd_penempatan'      => $d->kd_penempatan,
            'terkait'            => $this->labelTerkait($d),
            'tgl_input'          => $d->tgl_input,
            'user_input'         => $d->user_input,
            'url'                => $this->tautan('berkas.dokumen', ['kdDokumen' => $d->kd_dokumen, 'ukuran' => 'asli']),
            'url_kecil'          => $d->path_thumbnail
                ? $this->tautan('berkas.dokumen', ['kdDokumen' => $d->kd_dokumen, 'ukuran' => 'kecil'])
                : null,
            'url_unduh'          => $this->tautan('berkas.dokumen', ['kdDokumen' => $d->kd_dokumen, 'ukuran' => 'asli', 'unduh' => 1]),
        ];
    }

    private function labelTerkait(KaryawanDokumen $d): ?string
    {
        if ($d->kontrak) {
            $mulai   = $d->kontrak->tgl_mulai ?? $d->kontrak->tgl_efektif;
            $selesai = $d->kontrak->tgl_selesai ?? 'tanpa batas akhir';

            return 'Kontrak ' . ($d->kontrak->jenis?->nama ?? '-') . " ($mulai s.d. $selesai)";
        }

        if ($d->penempatan) {
            $selesai = $d->penempatan->tgl_selesai ?? 'sekarang';

            return 'Penempatan ' . ($d->penempatan->jenis?->nama ?? '-') . " ({$d->penempatan->tgl_mulai} s.d. $selesai)";
        }

        return null;
    }

    /** @return array{path:string,mime:string,nama:string}|null */
    public function lokasi(string $kdDokumen, string $ukuran): ?array
    {
        $d = KaryawanDokumen::where('kd_dokumen', $kdDokumen)
            ->where('lokasi_file', 'AKTIF')
            ->whereIn('status', ['AKTIF', 'DIGANTI'])
            ->first();

        if (!$d) {
            return null;
        }

        $kecil = $ukuran === 'kecil' && $d->path_thumbnail;
        $path  = $kecil ? $d->path_thumbnail : $d->path_penyimpanan;

        if (!$this->disk()->exists($path)) {
            return null;
        }

        return ['path' => $path, 'mime' => $kecil ? $this->mimeGambarKecil($path, $d->mime) : $d->mime, 'nama' => $d->nama_file_asli];
    }

    private function mimeGambarKecil(string $path, string $mimeAsli): string
    {
        return str_ends_with(strtolower($path), '.png') ? 'image/png' : ($mimeAsli === self::MIME_PDF ? 'image/jpeg' : $mimeAsli);
    }

    public function unggah(string $kd, array $d, UploadedFile $file, $actor): array
    {
        $baru = [];

        $hasil = $this->transaksi('unggahBerkasKaryawan', function () use ($kd, $d, $file, $actor, &$baru) {
            $kategori = MasterKategoriBerkas::where('kd_kategori_berkas', (string) ($d['kd_kategori_berkas'] ?? ''))
                ->where('status', 'AKTIF')
                ->first();

            $this->pastikan($kategori, 'Kategori berkas tidak ditemukan atau tidak aktif', 404);
            $this->pastikan(strtoupper($kategori->kode) !== self::KODE_FOTO, 'Pas foto diganti lewat tombol kamera pada foto karyawan');

            return $this->simpan($kd, $kategori, $d, $file, $actor, (int) config('berkas.sisi_gambar_dokumen', 2400), 'pdf', $baru);
        });

        if (!$hasil['status']) {
            $this->hapusFile($baru);
        }

        return $hasil;
    }

    public function unggahFoto(string $kd, UploadedFile $file, $actor): array
    {
        $baru = [];

        $hasil = $this->transaksi('unggahFotoKaryawan', function () use ($kd, $file, $actor, &$baru) {
            $kategori = MasterKategoriBerkas::whereRaw('LOWER(kode) = ?', [strtolower(self::KODE_FOTO)])
                ->where('status', 'AKTIF')
                ->first();

            $this->pastikan($kategori, 'Kategori berkas "' . self::KODE_FOTO . '" belum tersedia. Jalankan seeder KategoriBerkasSeeder', 500);

            return $this->simpan(
                $kd,
                $kategori,
                ['kd_kategori_berkas' => $kategori->kd_kategori_berkas, 'judul' => 'Pas foto'],
                $file,
                $actor,
                1024,
                'gambar',
                $baru,
            );
        });

        if (!$hasil['status']) {
            $this->hapusFile($baru);
        }

        return $hasil;
    }

    /**
     * @param  string $izin 'pdf' untuk berkas dokumen, 'gambar' untuk foto
     * @return array{mime:string,jenis:string}
     */
    private function periksaJenisFile(UploadedFile $file, string $izin): array
    {
        $lokasi = (string) $file->getRealPath();
        $mime   = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($lokasi);

        if ($izin === 'gambar') {
            $this->pastikan(in_array($mime, self::MIME_GAMBAR, true), 'Foto harus berformat JPG atau PNG');
            $jenis = 'gambar';
        } else {
            $this->pastikan($mime === self::MIME_PDF, 'Berkas harus berformat PDF');

            // Tanda tangan PDF harus ada di awal file; menolak file lain yang hanya menyamar
            $kepala = (string) file_get_contents($lokasi, false, null, 0, 1024);
            $this->pastikan(str_contains($kepala, '%PDF-'), 'File PDF tidak valid');
            $jenis = 'pdf';
        }

        $batas = $this->batas();
        $maks  = ($jenis === 'pdf' ? $batas['pdf_kb'] : $batas['gambar_kb']) * 1024;

        $this->pastikan(
            (int) $file->getSize() <= $maks,
            ($jenis === 'pdf' ? 'Ukuran PDF maksimal ' : 'Ukuran foto maksimal ') . $this->teksUkuran($maks),
        );

        return ['mime' => $mime, 'jenis' => $jenis];
    }

    private function teksUkuran(int $byte): string
    {
        return $byte >= 1048576 ? rtrim(rtrim(number_format($byte / 1048576, 1, ',', ''), '0'), ',') . ' MB' : round($byte / 1024) . ' KB';
    }

    private function namaAsli(UploadedFile $file, string $bawaan): string
    {
        $nama = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $nama = preg_replace('/[\x00-\x1F\x7F]+/u', '', $nama) ?? '';
        $nama = trim(mb_substr($nama, 0, 255, 'UTF-8'));

        return $nama === '' ? $bawaan : $nama;
    }

    private function bersihTeks(?string $teks, int $maks): ?string
    {
        $teks = trim((string) preg_replace('/\s+/u', ' ', (string) $teks));

        return $teks === '' ? null : mb_substr($teks, 0, $maks, 'UTF-8');
    }

    private function snapshot(KaryawanDokumen|array $d, string $kategori): array
    {
        $a = $d instanceof KaryawanDokumen ? $d->getAttributes() : $d;

        return [
            'kategori'       => $kategori,
            'judul'          => $a['judul'] ?? null,
            'nomor_dokumen'  => $a['nomor_dokumen'] ?? null,
            'nama_file_asli' => $a['nama_file_asli'] ?? null,
            'versi'          => $a['versi'] ?? null,
        ];
    }

    private function simpan(string $kd, MasterKategoriBerkas $kategori, array $d, UploadedFile $file, $actor, int $sisiGambar, string $izin, array &$baru): array
    {
        $this->ambilKaryawanTerkunci($kd);

        $info = $this->periksaJenisFile($file, $izin);
        $kode = strtoupper($kategori->kode);

        // Tanggal
        $terbit     = $this->bersihTeks($d['tgl_terbit'] ?? null, 10);
        $kedaluwarsa = $kategori->punya_kedaluwarsa === 'YA' ? $this->bersihTeks($d['tgl_kedaluwarsa'] ?? null, 10) : null;

        foreach (['Tanggal terbit' => $terbit, 'Tanggal kedaluwarsa' => $kedaluwarsa] as $nama => $nilai) {
            $this->pastikan($nilai === null || $this->tanggalValid($nilai), "$nama tidak valid");
        }

        $this->pastikan($terbit === null || $kedaluwarsa === null || $kedaluwarsa >= $terbit, 'Tanggal kedaluwarsa tidak boleh sebelum tanggal terbit');

        // Berkas yang digantikan
        $lama = collect();

        if (!empty($d['kd_dokumen_diganti'])) {
            $target = KaryawanDokumen::lockForUpdate()
                ->where('kd_dokumen', $d['kd_dokumen_diganti'])
                ->where('kd_karyawan', $kd)
                ->where('status', 'AKTIF')
                ->first();

            $this->pastikan($target && $target->kd_kategori_berkas === $kategori->kd_kategori_berkas, 'Berkas yang akan diganti tidak ditemukan', 404);
            $lama = collect([$target]);
        } elseif ($kategori->boleh_banyak === 'TIDAK') {
            $lama = KaryawanDokumen::lockForUpdate()
                ->where('kd_karyawan', $kd)
                ->where('kd_kategori_berkas', $kategori->kd_kategori_berkas)
                ->where('status', 'AKTIF')
                ->orderByDesc('versi')
                ->get();
        }

        $sebelumnya = $lama->first();

        $kdKontrak    = null;
        $kdPenempatan = null;

        if ($kode === 'KONTRAK') {
            $kdKontrak = $d['kd_kontrak'] ?? $sebelumnya?->kd_kontrak;
            $this->pastikan($kdKontrak, 'Pilih kontrak yang berkasnya diunggah');
            $this->pastikan(
                KaryawanKontrak::where('kd_kontrak', $kdKontrak)->where('kd_karyawan', $kd)->where('dibatalkan', 'TIDAK')->exists(),
                'Kontrak tidak ditemukan',
                404,
            );
        } elseif ($kode === 'SK_PENEMPATAN') {
            $kdPenempatan = $d['kd_penempatan'] ?? $sebelumnya?->kd_penempatan;
            $this->pastikan($kdPenempatan, 'Pilih penempatan yang SK-nya diunggah');
            $this->pastikan(
                KaryawanPenempatan::where('kd_penempatan', $kdPenempatan)->where('kd_karyawan', $kd)->where('dibatalkan', 'TIDAK')->exists(),
                'Penempatan tidak ditemukan',
                404,
            );
        }

        $uuid   = (string) Str::uuid();
        $folder = 'karyawan/' . $this->aman($kd) . '/' . ($kode === self::KODE_FOTO ? 'foto' : strtolower($this->aman($kategori->kode)));
        $path   = (string) $file->getRealPath();

        if ($info['jenis'] === 'gambar') {
            $olah   = PengolahGambar::olah($path, $sisiGambar, 256);
            $utama  = "$folder/$uuid.{$olah['ekstensi']}";
            $kecil  = "$folder/{$uuid}_kecil.{$olah['ekstensi']}";

            $this->pastikan($this->disk()->put($utama, $olah['utama']), 'Berkas gagal disimpan', 500);
            $baru[] = $utama;
            $this->pastikan($this->disk()->put($kecil, $olah['kecil']), 'Berkas gagal disimpan', 500);
            $baru[] = $kecil;

            $mime     = $olah['mime'];
            $ukuran   = strlen($olah['utama']);
            $checksum = hash('sha256', $olah['utama']);
            $ekstensi = $olah['ekstensi'];
        } else {
            $utama = "$folder/$uuid.pdf";
            $kecil = null;

            $aliran = fopen($path, 'rb');
            $this->pastikan($aliran !== false, 'File tidak bisa dibaca', 500);

            try {
                $this->pastikan($this->disk()->put($utama, $aliran), 'Berkas gagal disimpan', 500);
            } finally {
                fclose($aliran);
            }

            $baru[] = $utama;

            $mime     = self::MIME_PDF;
            $ukuran   = (int) filesize($path);
            $checksum = (string) hash_file('sha256', $path);
            $ekstensi = 'pdf';
        }

        $namaAsli = $this->namaAsli($file, "berkas.$ekstensi");
        $judul    = $this->bersihTeks($d['judul'] ?? null, 200)
            ?? $this->bersihTeks(pathinfo($namaAsli, PATHINFO_FILENAME), 200)
            ?? $kategori->nama;
        $judul    = mb_strtoupper($judul, 'UTF-8');
        $nomor    = $this->bersihTeks($d['nomor_dokumen'] ?? null, 100);
        $nomor    = $nomor === null ? null : mb_strtoupper($nomor, 'UTF-8');

        // Versi lama menjadi DIGANTI (file fisiknya tetap ada)
        foreach ($lama as $l) {
            $l->update(['status' => 'DIGANTI']);
        }

        $kdDokumen = $this->nextCode(KaryawanDokumen::class, 'kd_dokumen', 'DOK');

        $dokumen = KaryawanDokumen::create([
            'kd_dokumen'            => $kdDokumen,
            'kd_karyawan'           => $kd,
            'kd_kategori_berkas'    => $kategori->kd_kategori_berkas,
            'judul'                 => $judul,
            'nomor_dokumen'         => $nomor,
            'nama_file_asli'        => $namaAsli,
            'path_penyimpanan'      => $utama,
            'path_thumbnail'        => $kecil,
            'mime'                  => $mime,
            'ukuran_byte'           => $ukuran,
            'checksum'              => $checksum,
            'tgl_terbit'            => $terbit,
            'tgl_kedaluwarsa'       => $kedaluwarsa,
            'kd_kontrak'            => $kdKontrak,
            'kd_penempatan'         => $kdPenempatan,
            'kd_dokumen_sebelumnya' => $sebelumnya?->kd_dokumen,
            'versi'                 => $sebelumnya ? ((int) $sebelumnya->versi) + 1 : 1,
            'status'                => 'AKTIF',
            'lokasi_file'           => 'AKTIF',
        ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());

        $this->catatRiwayatKaryawan(
            $kd,
            'UNGGAH_DOKUMEN',
            'DOKUMEN',
            $kdDokumen,
            $sebelumnya ? $this->snapshot($sebelumnya, $kategori->nama) : null,
            $this->snapshot($dokumen, $kategori->nama),
            $this->hariIni(),
            null,
            $actor,
        );

        return [
            'message' => $sebelumnya ? 'Berkas diunggah dan menggantikan versi sebelumnya' : 'Berkas berhasil diunggah',
            'data'    => ['kd_dokumen' => $kdDokumen, 'versi' => (int) $dokumen->versi, 'menggantikan' => $sebelumnya?->kd_dokumen],
        ];
    }

    public function prosesHapusBerkasKontrak(string $kdKaryawan, string $kdKontrak, string $alasan, $actor): int
    {
        $daftar = KaryawanDokumen::with('kategori:kd_kategori_berkas,nama')
            ->lockForUpdate()
            ->where('kd_karyawan', $kdKaryawan)
            ->where('kd_kontrak', $kdKontrak)
            ->where('status', 'AKTIF')
            ->get();

        $alasan = mb_strtoupper(mb_substr('KONTRAK DIBATALKAN: ' . $alasan, 0, 500, 'UTF-8'), 'UTF-8');

        foreach ($daftar as $d) {
            $d->update(['status' => 'DIHAPUS']);

            $this->catatRiwayatKaryawan(
                $kdKaryawan,
                'DIBATALKAN',
                'DOKUMEN',
                $d->kd_dokumen,
                $this->snapshot($d, (string) $d->kategori?->nama) + ['status' => 'AKTIF'],
                ['status' => 'DIHAPUS'],
                $this->hariIni(),
                $alasan,
                $actor,
            );
        }

        return $daftar->count();
    }

    public function hapus(string $kd, string $kdDokumen, string $alasan, $actor): array
    {
        return $this->transaksi('hapusBerkasKaryawan', function () use ($kd, $kdDokumen, $alasan, $actor) {
            $this->ambilKaryawanTerkunci($kd);

            $d = KaryawanDokumen::with('kategori:kd_kategori_berkas,nama')
                ->lockForUpdate()
                ->where('kd_dokumen', $kdDokumen)
                ->where('kd_karyawan', $kd)
                ->first();

            $this->pastikan($d, 'Berkas tidak ditemukan', 404);
            $this->pastikan($d->status === 'AKTIF', 'Hanya berkas aktif yang bisa dihapus', 409);

            $alasan = $this->bersihTeks($alasan, 500);
            $alasan = $alasan === null ? null : mb_strtoupper($alasan, 'UTF-8');
            $this->pastikan($alasan !== null && mb_strlen($alasan, 'UTF-8') >= 5, 'Alasan minimal 5 karakter');

            $d->update(['status' => 'DIHAPUS']);

            $this->catatRiwayatKaryawan(
                $kd,
                'DIBATALKAN',
                'DOKUMEN',
                $kdDokumen,
                $this->snapshot($d, (string) $d->kategori?->nama) + ['status' => 'AKTIF'],
                ['status' => 'DIHAPUS'],
                $this->hariIni(),
                $alasan,
                $actor,
            );

            return ['message' => 'Berkas dihapus', 'data' => null];
        });
    }
}
