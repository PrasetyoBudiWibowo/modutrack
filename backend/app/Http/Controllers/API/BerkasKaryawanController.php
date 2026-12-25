<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\BerkasKaryawanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BerkasKaryawanController extends Controller
{
    use RespondsWithService;

    public function __construct(protected BerkasKaryawanService $service) {}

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

    public function tampilDraft(string $kdBerkas, string $ukuran)
    {
        return $this->kirimFile($this->service->lokasiBerkasDraft($kdBerkas, $ukuran));
    }

    public function tampilDokumen(string $kdDokumen, string $ukuran)
    {
        return $this->kirimFile($this->service->lokasiDokumen($kdDokumen, $ukuran));
    }

    private function kirimFile(?array $berkas)
    {
        if ($berkas === null) {
            return response()->json(['status' => false, 'message' => 'Berkas tidak ditemukan'], 404);
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk(BerkasKaryawanService::DISK);

        return $disk->response($berkas['path'], null, [
            'Content-Type'           => $berkas['mime'],
            'Cache-Control'          => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
