<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\ImportKaryawanService;
use Illuminate\Http\Request;

class ImportKaryawanController extends Controller
{
    use RespondsWithService;

    public function __construct(protected ImportKaryawanService $service) {}

    private function aturan(): array
    {
        return ['file' => ['required', 'file', 'mimes:xlsx', 'max:2048']];
    }

    private function pesan(): array
    {
        return [
            'file.required' => 'File Excel harus dipilih',
            'file.file'     => 'File tidak valid',
            'file.mimes'    => 'File harus berformat .xlsx',
            'file.max'      => 'Ukuran file maksimal 2 MB',
            'file.uploaded' => 'File gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB',
        ];
    }

    /** Memeriksa file tanpa menyimpan apa pun. */
    public function periksa(Request $request)
    {
        return $this->execute($request, 'periksaImportKaryawan', $this->aturan(), $this->pesan(), function ($v, $actor) {
            @set_time_limit(300);

            return $this->service->periksa($v['file']->getRealPath(), $actor);
        });
    }

    public function simpan(Request $request)
    {
        return $this->execute($request, 'simpanImportKaryawan', $this->aturan(), $this->pesan(), function ($v, $actor) {
            @set_time_limit(300);

            return $this->service->simpan($v['file']->getRealPath(), $actor);
        });
    }
}
