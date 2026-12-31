<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\KaryawanKoreksiService;
use Closure;
use Illuminate\Http\Request;

/** Koreksi periode kontrak, penempatan, atasan, dan status kerja yang salah input. */
class KaryawanKoreksiController extends Controller
{
    use RespondsWithService;

    public function __construct(private KaryawanKoreksiService $service) {}

    /**
     * Tanggal yang tidak dikirim tidak diubah. Mengirim tgl_selesai kosong (null) berarti
     * periode tanpa batas akhir.
     */
    private function aturan(): array
    {
        return [
            'tgl_mulai'   => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'tgl_selesai' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'alasan'      => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    private function pesan(): array
    {
        return [
            'date_format'     => 'Format tanggal harus TTTT-BB-HH',
            'alasan.required' => 'Alasan koreksi wajib diisi',
            'alasan.string'   => 'Alasan koreksi wajib diisi',
            'alasan.min'      => 'Alasan koreksi minimal 5 karakter',
            'alasan.max'      => 'Alasan koreksi maksimal 500 karakter',
        ];
    }

    private function proses(Request $request, string $nama, Closure $panggil)
    {
        $log = AppLogger::getLogger($nama);

        $log->info('<=== MULAI PROSES ' . $nama . ' =====>');

        $response = $this->execute(
            $request,
            $nama,
            $this->aturan(),
            $this->pesan(),
            function ($validated, $actor) use ($log, $panggil) {
                $log->info('<=== LOLOS LANGKAH CEK KE-1 (VALIDASI INPUT) =====>');

                $hasil = $panggil($validated, $actor);

                $log->info('<=== PROSES DI SERVICE SELESAI =====>');

                return $hasil;
            },
        );

        $log->info('<=== ' . $nama . ' SELESAI =====>');

        return $response;
    }

    public function kontrak(Request $request, string $kdKontrak)
    {
        return $this->proses($request, 'KOREKSI-KONTRAK', fn($v, $actor) => $this->service->koreksiKontrak($kdKontrak, $v, $actor));
    }

    public function penempatan(Request $request, string $kdPenempatan)
    {
        return $this->proses($request, 'KOREKSI-PENEMPATAN', fn($v, $actor) => $this->service->koreksiPenempatan($kdPenempatan, $v, $actor));
    }

    public function atasan(Request $request, string $kdAtasan)
    {
        return $this->proses($request, 'KOREKSI-ATASAN', fn($v, $actor) => $this->service->koreksiAtasan($kdAtasan, $v, $actor));
    }

    public function statusKerja(Request $request, string $kdStatus)
    {
        return $this->proses($request, 'KOREKSI-STATUS-KERJA', fn($v, $actor) => $this->service->koreksiStatusKerja($kdStatus, $v, $actor));
    }
}
