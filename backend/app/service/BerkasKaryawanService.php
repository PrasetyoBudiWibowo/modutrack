<?php

namespace App\Service;

use App\Helper\PengolahGambar;
use App\Models\DraftKaryawan;
use App\Models\KaryawanDokumen;
use App\Models\KaryawanDraftBerkas;
use App\Models\MasterKategoriBerkas;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\RunsInTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class BerkasKaryawanService
{
    use GeneratesAuditData, RunsInTransaction;

    public const DISK = 'local';

    private const KODE_KATEGORI_FOTO = 'PAS_FOTO';
    private const MENIT_TAUTAN       = 30;

    private function disk()
    {
        return Storage::disk(self::DISK);
    }

    private function aman(string $teks): string
    {
        $bersih = preg_replace('/[^A-Za-z0-9_-]/', '', $teks) ?? '';

        $this->pastikan($bersih !== '', 'Kode tidak valid untuk nama folder', 500);

        return $bersih;
    }

    private function namaAsli(UploadedFile $file, string $ekstensi): string
    {
        $nama = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $nama = preg_replace('/[\x00-\x1F\x7F]+/u', '', $nama) ?? '';
        $nama = trim(mb_substr($nama, 0, 255, 'UTF-8'));

        return $nama === '' ? "foto.$ekstensi" : $nama;
    }

    private function kategoriFoto(): MasterKategoriBerkas
    {
        $kategori = MasterKategoriBerkas::whereRaw('LOWER(kode) = ?', [strtolower(self::KODE_KATEGORI_FOTO)])
            ->where('status', 'AKTIF')
            ->first();

        $this->pastikan(
            $kategori,
            'Kategori berkas "' . self::KODE_KATEGORI_FOTO . '" belum tersedia. Jalankan seeder KategoriBerkasSeeder',
            500,
        );

        return $kategori;
    }

    /** Draft milik pengguna ini yang masih dikerjakan. Draft orang lain dianggap tidak ada. */
    private function draftAktif(string $kd, $actor): DraftKaryawan
    {
        $draft = DraftKaryawan::lockForUpdate()->find($kd);

        $this->pastikan($draft && $draft->kd_user === $actor->kd_user, 'Draft tidak ditemukan', 404);
        $this->pastikan($draft->status === 'DRAFT', 'Draft ini sudah tidak bisa diubah lagi', 409);

        return $draft;
    }

    private function tautan(string $nama, array $parameter): string
    {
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

    public function buangSalinan(array $path): void
    {
        $this->hapusFile($path);
    }


    private function infoDraft(KaryawanDraftBerkas $b): array
    {
        return [
            'kd_berkas'      => $b->kd_berkas,
            'nama_file_asli' => $b->nama_file_asli,
            'mime'           => $b->mime,
            'ukuran_byte'    => $b->ukuran_byte,
            'url'            => $this->tautan('berkas.draft', ['kdBerkas' => $b->kd_berkas, 'ukuran' => 'asli']),
            'url_kecil'      => $this->tautan('berkas.draft', ['kdBerkas' => $b->kd_berkas, 'ukuran' => 'kecil']),
        ];
    }

    public function fotoDraft(string $kd, $actor): array
    {
        $draft = DraftKaryawan::find($kd);

        if (!$draft || $draft->kd_user !== $actor->kd_user) {
            return ['status' => false, 'code' => 404, 'message' => 'Draft tidak ditemukan'];
        }

        $b = KaryawanDraftBerkas::where('kd_draft', $kd)->where('jenis', 'FOTO')->first();

        return ['status' => true, 'message' => 'Foto berhasil diambil', 'data' => $b ? $this->infoDraft($b) : null];
    }

    public function unggahFotoDraft(string $kd, UploadedFile $file, $actor): array
    {
        $baru = [];

        $hasil = $this->transaksi('unggahFotoDraft', function () use ($kd, $file, $actor, &$baru) {
            $this->draftAktif($kd, $actor);

            $olah = PengolahGambar::olah((string) $file->getRealPath());

            $uuid   = (string) Str::uuid();
            $folder = 'draft/' . $this->aman($kd) . '/foto';
            $utama  = "$folder/$uuid.{$olah['ekstensi']}";
            $kecil  = "$folder/{$uuid}_kecil.{$olah['ekstensi']}";

            $this->pastikan($this->disk()->put($utama, $olah['utama']), 'Foto gagal disimpan', 500);
            $baru[] = $utama;
            $this->pastikan($this->disk()->put($kecil, $olah['kecil']), 'Foto gagal disimpan', 500);
            $baru[] = $kecil;

            $kolom = [
                'nama_file_asli'   => $this->namaAsli($file, $olah['ekstensi']),
                'path_penyimpanan' => $utama,
                'path_thumbnail'   => $kecil,
                'mime'             => $olah['mime'],
                'ukuran_byte'      => strlen($olah['utama']),
                'checksum'         => hash('sha256', $olah['utama']),
            ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields();

            $lama = KaryawanDraftBerkas::where('kd_draft', $kd)->where('jenis', 'FOTO')->lockForUpdate()->first();

            if ($lama) {
                $fileLama = [$lama->path_penyimpanan, $lama->path_thumbnail];
                $lama->update($kolom);
                $b = $lama;

                DB::afterCommit(fn() => $this->hapusFile($fileLama));
            } else {
                $b = KaryawanDraftBerkas::create([
                    'kd_berkas' => $this->nextCode(KaryawanDraftBerkas::class, 'kd_berkas', 'DBK'),
                    'kd_draft'  => $kd,
                    'jenis'     => 'FOTO',
                ] + $kolom);
            }

            return ['message' => 'Foto berhasil diunggah', 'data' => $this->infoDraft($b)];
        });

        if (!$hasil['status']) {
            $this->hapusFile($baru);
        }

        return $hasil;
    }

    public function hapusFotoDraft(string $kd, $actor): array
    {
        return $this->transaksi('hapusFotoDraft', function () use ($kd, $actor) {
            $this->draftAktif($kd, $actor);

            $b = KaryawanDraftBerkas::where('kd_draft', $kd)->where('jenis', 'FOTO')->lockForUpdate()->first();

            if ($b) {
                $fileLama = [$b->path_penyimpanan, $b->path_thumbnail];
                $b->delete();

                DB::afterCommit(fn() => $this->hapusFile($fileLama));
            }

            return ['message' => 'Foto dihapus', 'data' => null];
        });
    }

    /**
     * Memindahkan foto draft menjadi dokumen karyawan. Dipanggil di dalam transaksi penyimpanan draft,
     * setelah karyawan berhasil dibuat. File disalin (bukan dipindah) agar draft tetap utuh bila transaksi gagal.
     *
     * @return string[] path file baru; pemanggil harus menghapusnya lewat buangSalinan() bila transaksi gagal
     */
    public function pindahkanFotoDraft(string $kdDraft, string $kdKaryawan, $actor): array
    {
        $b = KaryawanDraftBerkas::where('kd_draft', $kdDraft)->where('jenis', 'FOTO')->lockForUpdate()->first();

        if (!$b) {
            return [];
        }

        $kategori = $this->kategoriFoto();
        $folder   = 'karyawan/' . $this->aman($kdKaryawan) . '/foto';
        $utama    = "$folder/" . basename($b->path_penyimpanan);
        $kecil    = $b->path_thumbnail ? "$folder/" . basename($b->path_thumbnail) : null;
        $salinan  = [];

        try {
            $this->pastikan($this->disk()->copy($b->path_penyimpanan, $utama), 'Foto gagal dipindahkan', 500);
            $salinan[] = $utama;

            if ($kecil) {
                $this->pastikan($this->disk()->copy($b->path_thumbnail, $kecil), 'Foto gagal dipindahkan', 500);
                $salinan[] = $kecil;
            }

            KaryawanDokumen::create([
                'kd_dokumen'         => $this->nextCode(KaryawanDokumen::class, 'kd_dokumen', 'DOK'),
                'kd_karyawan'        => $kdKaryawan,
                'kd_kategori_berkas' => $kategori->kd_kategori_berkas,
                'judul'              => 'Pas foto',
                'nama_file_asli'     => $b->nama_file_asli,
                'path_penyimpanan'   => $utama,
                'path_thumbnail'     => $kecil,
                'mime'               => $b->mime,
                'ukuran_byte'        => $b->ukuran_byte,
                'checksum'           => $b->checksum,
                'versi'              => 1,
                'status'             => 'AKTIF',
                'lokasi_file'        => 'AKTIF',
            ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());
        } catch (\Throwable $e) {
            $this->hapusFile($salinan);

            throw $e;
        }

        return $salinan;
    }

    public function bersihkanDraft(string $kd): void
    {
        try {
            $this->disk()->deleteDirectory('draft/' . $this->aman($kd));
            KaryawanDraftBerkas::where('kd_draft', $kd)->delete();
        } catch (\Throwable $e) {
            Log::warning("Berkas draft $kd gagal dibersihkan: " . $e->getMessage());
        }
    }

    /**
     * Jaring pengaman harian: membersihkan berkas draft yang sudah dibuang, kedaluwarsa, atau disimpan,
     * serta folder yatim yang tidak punya draft aktif.
     *
     * @return int jumlah draft yang berkasnya dibersihkan
     */
    public function bersihkanBerkasDraftTidakAktif(): int
    {
        $kdDraft = DB::table('karyawan_draft_berkas as b')
            ->join('draft_karyawan as d', 'd.kd_draft', '=', 'b.kd_draft')
            ->where('d.status', '<>', 'DRAFT')
            ->distinct()
            ->pluck('b.kd_draft')
            ->all();

        $folder = array_map('basename', $this->disk()->directories('draft'));
        $aktif  = $folder === []
            ? []
            : DraftKaryawan::whereIn('kd_draft', $folder)->where('status', 'DRAFT')->pluck('kd_draft')->all();

        $kdDraft = array_values(array_unique(array_merge($kdDraft, array_diff($folder, $aktif))));

        foreach ($kdDraft as $kd) {
            $this->bersihkanDraft($kd);
        }

        return count($kdDraft);
    }

    public function fotoKaryawan(string $kdKaryawan): array
    {
        $d = KaryawanDokumen::where('kd_karyawan', $kdKaryawan)
            ->where('status', 'AKTIF')
            ->where('lokasi_file', 'AKTIF')
            ->whereHas('kategori', fn($q) => $q->whereRaw('LOWER(kode) = ?', [strtolower(self::KODE_KATEGORI_FOTO)]))
            ->orderByDesc('versi')
            ->first();

        return [
            'status'  => true,
            'message' => 'Foto berhasil diambil',
            'data'    => $d ? [
                'kd_dokumen'     => $d->kd_dokumen,
                'nama_file_asli' => $d->nama_file_asli,
                'mime'           => $d->mime,
                'ukuran_byte'    => (int) $d->ukuran_byte,
                'url'            => $this->tautan('berkas.dokumen', ['kdDokumen' => $d->kd_dokumen, 'ukuran' => 'asli']),
                'url_kecil'      => $this->tautan('berkas.dokumen', ['kdDokumen' => $d->kd_dokumen, 'ukuran' => 'kecil']),
            ] : null,
        ];
    }

    /**
     * Tautan gambar kecil foto aktif untuk banyak karyawan sekaligus (satu query), dipakai daftar karyawan.
     *
     * @param  string[] $kdKaryawan
     * @return array<string,string> kd_karyawan => tautan; karyawan tanpa foto tidak ada di hasil
     */
    public function fotoKecilBanyak(array $kdKaryawan): array
    {
        if ($kdKaryawan === []) {
            return [];
        }

        $baris = DB::table('karyawan_dokumen as d')
            ->join('master_kategori_berkas as k', 'k.kd_kategori_berkas', '=', 'd.kd_kategori_berkas')
            ->whereIn('d.kd_karyawan', $kdKaryawan)
            ->whereRaw('LOWER(k.kode) = ?', [strtolower(self::KODE_KATEGORI_FOTO)])
            ->where('d.status', 'AKTIF')
            ->where('d.lokasi_file', 'AKTIF')
            ->orderBy('d.kd_karyawan')
            ->orderByDesc('d.versi')
            ->get(['d.kd_karyawan', 'd.kd_dokumen']);

        $hasil = [];

        foreach ($baris as $r) {
            // versi terbaru lebih dulu; yang lama dilewati
            if (!isset($hasil[$r->kd_karyawan])) {
                $hasil[$r->kd_karyawan] = $this->tautan('berkas.dokumen', ['kdDokumen' => $r->kd_dokumen, 'ukuran' => 'kecil']);
            }
        }

        return $hasil;
    }


    /** @return array{path:string,mime:string,nama:string}|null */
    public function lokasiBerkasDraft(string $kdBerkas, string $ukuran): ?array
    {
        $b = KaryawanDraftBerkas::find($kdBerkas);

        return $b ? $this->pilihFile($b->path_penyimpanan, $b->path_thumbnail, $b->mime, $b->nama_file_asli, $ukuran) : null;
    }

    /** @return array{path:string,mime:string,nama:string}|null */
    public function lokasiDokumen(string $kdDokumen, string $ukuran): ?array
    {
        $d = KaryawanDokumen::where('kd_dokumen', $kdDokumen)->where('lokasi_file', 'AKTIF')->first();

        return $d ? $this->pilihFile($d->path_penyimpanan, $d->path_thumbnail, $d->mime, $d->nama_file_asli, $ukuran) : null;
    }

    private function pilihFile(string $utama, ?string $kecil, string $mime, string $nama, string $ukuran): ?array
    {
        $path = $ukuran === 'kecil' && $kecil ? $kecil : $utama;

        if (!$this->disk()->exists($path)) {
            return null;
        }

        return ['path' => $path, 'mime' => $mime, 'nama' => $nama];
    }
}
