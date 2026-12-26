<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\BerkasKaryawanService;
use App\Service\DokumenKaryawanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BerkasKaryawanController extends Controller
{
    use RespondsWithService;

    public function __construct(
        protected BerkasKaryawanService $service,
        protected DokumenKaryawanService $dokumen,
    ) {}

    /** Berkas dokumen hanya PDF, jadi batasnya batas PDF. */
    private function maksKb(): int
    {
        return $this->dokumen->batas()['pdf_kb'];
    }

    private function pesanFoto(): array
    {
        return [
            'foto.required'  => 'Pilih file foto dulu',
            'foto.file'      => 'File foto tidak valid',
            'foto.uploaded'  => 'Foto gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB',
            'foto.mimetypes' => 'Foto harus berformat JPG atau PNG',
            'foto.max'       => 'Ukuran foto maksimal 5 MB',
        ];
    }

    private function pesanBerkas(): array
    {
        return [
            'berkas.required'                 => 'Pilih file dulu',
            'berkas.file'                     => 'File tidak valid',
            'berkas.uploaded'                 => 'File gagal diunggah. Pastikan ukurannya tidak melebihi batas',
            'berkas.mimetypes'                => 'Berkas harus berformat PDF',
            'berkas.max'                      => 'Ukuran file melebihi batas',
            'kd_kategori_berkas.required'     => 'Kategori berkas wajib dipilih',
            'judul.max'                       => 'Judul maksimal 200 karakter',
            'nomor_dokumen.max'               => 'Nomor dokumen maksimal 100 karakter',
            'tgl_terbit.date_format'          => 'Tanggal terbit tidak valid',
            'tgl_kedaluwarsa.date_format'     => 'Tanggal kedaluwarsa tidak valid',
        ];
    }

    public function fotoDraft(Request $request, string $kd)
    {
        return $this->execute($request, 'fotoDraftKaryawan', [], [], fn($v, $actor) => $this->service->fotoDraft($kd, $actor));
    }

    public function unggahFotoDraft(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'unggahFotoDraftKaryawan',
            ['foto' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'max:5120']],
            $this->pesanFoto(),
            fn($v, $actor) => $this->service->unggahFotoDraft($kd, $v['foto'], $actor),
        );
    }

    public function hapusFotoDraft(Request $request, string $kd)
    {
        return $this->execute($request, 'hapusFotoDraftKaryawan', [], [], fn($v, $actor) => $this->service->hapusFotoDraft($kd, $actor));
    }

    public function fotoKaryawan(Request $request, string $kd)
    {
        return $this->execute($request, 'fotoKaryawan', [], [], fn($v, $actor) => $this->service->fotoKaryawan($kd));
    }

    public function unggahFoto(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'unggahFotoKaryawan',
            ['foto' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'max:5120']],
            $this->pesanFoto(),
            fn($v, $actor) => $this->dokumen->unggahFoto($kd, $v['foto'], $actor),
        );
    }


    public function daftarBerkas(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'daftarBerkasKaryawan',
            ['semua' => ['nullable', 'boolean']],
            [],
            fn($v, $actor) => $this->dokumen->daftar($kd, (bool) ($v['semua'] ?? false)),
        );
    }

    public function unggahBerkas(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'unggahBerkasKaryawan',
            [
                'berkas'             => ['required', 'file', 'mimetypes:application/pdf', 'max:' . $this->maksKb()],
                'kd_kategori_berkas' => ['required', 'string', 'max:50'],
                'judul'              => ['nullable', 'string', 'max:200'],
                'nomor_dokumen'      => ['nullable', 'string', 'max:100'],
                'tgl_terbit'         => ['nullable', 'date_format:Y-m-d'],
                'tgl_kedaluwarsa'    => ['nullable', 'date_format:Y-m-d'],
                'kd_kontrak'         => ['nullable', 'string', 'max:50'],
                'kd_penempatan'      => ['nullable', 'string', 'max:50'],
                'kd_dokumen_diganti' => ['nullable', 'string', 'max:50'],
            ],
            $this->pesanBerkas(),
            fn($v, $actor) => $this->dokumen->unggah($kd, $v, $v['berkas'], $actor),
        );
    }

    public function hapusBerkas(Request $request, string $kd, string $kdDokumen)
    {
        return $this->execute(
            $request,
            'hapusBerkasKaryawan',
            ['alasan' => ['required', 'string', 'min:5', 'max:500']],
            ['alasan.required' => 'Alasan wajib diisi', 'alasan.min' => 'Alasan minimal 5 karakter'],
            fn($v, $actor) => $this->dokumen->hapus($kd, $kdDokumen, $v['alasan'], $actor),
        );
    }

    public function tampilDraft(string $kdBerkas, string $ukuran)
    {
        return $this->kirimFile($this->service->lokasiBerkasDraft($kdBerkas, $ukuran));
    }

    public function tampilDokumen(Request $request, string $kdDokumen, string $ukuran)
    {
        return $this->kirimFile($this->dokumen->lokasi($kdDokumen, $ukuran), $request->boolean('unduh'));
    }

    private function kirimFile(?array $berkas, bool $unduh = false)
    {
        if ($berkas === null) {
            return response()->json(['status' => false, 'message' => 'Berkas tidak ditemukan'], 404);
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk(BerkasKaryawanService::DISK);

        return $disk->response($berkas['path'], $berkas['nama'], [
            'Content-Type'           => $berkas['mime'],
            'Cache-Control'          => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ], $unduh ? 'attachment' : 'inline');
    }
}
