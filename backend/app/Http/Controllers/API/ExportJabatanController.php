<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\Controller;
use App\Service\ExportJabatanService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ExportJabatanController extends Controller
{
    protected $exportJabatanService;

    public function __construct(ExportJabatanService $exportJabatanService)
    {
        $this->exportJabatanService = $exportJabatanService;
    }

    private function aturanExportJabatan(): array
    {
        $aturan = [
            'cakupan'         => ['required', 'in:tampilan,semua,perusahaan,cabang'],
            'kd_jabatan'      => ['required_if:cakupan,tampilan', 'nullable', 'array', 'max:20000'],
            'kd_jabatan.*'    => ['string', 'max:30'],
            'kd_perusahaan'   => ['required_if:cakupan,perusahaan', 'nullable', 'array', 'max:500'],
            'kd_perusahaan.*' => ['string', 'exists:master_perusahaan,kd_perusahaan'],
            'kd_jabatan_akar' => ['required_if:cakupan,cabang', 'nullable', 'string', 'exists:master_jabatan,kd_jabatan'],
            'sertakan_akar'   => ['nullable', 'boolean'],
            'tampil_nonaktif' => ['nullable', 'boolean'],
            'kolom_tambahan'  => ['nullable', 'boolean'],
            'bentuk'          => ['required', 'in:datar,per-perusahaan,pohon'],
            'label_filter'    => ['nullable', 'string', 'max:500'],
        ];

        return $aturan;
    }

    private function ambilOpsiExportJabatan(Request $request): array
    {
        $validated = $request->validate($this->aturanExportJabatan());

        $opsi = [
            'cakupan'         => $validated['cakupan'],
            'kd_jabatan'      => $validated['kd_jabatan'] ?? [],
            'kd_perusahaan'   => $validated['kd_perusahaan'] ?? [],
            'kd_jabatan_akar' => $validated['kd_jabatan_akar'] ?? null,
            'sertakan_akar'   => (bool) ($validated['sertakan_akar'] ?? true),
            'tampil_nonaktif' => (bool) ($validated['tampil_nonaktif'] ?? true),
            'kolom_tambahan'  => (bool) ($validated['kolom_tambahan'] ?? true),
            'bentuk'          => $validated['bentuk'],
            'label_filter'    => $validated['label_filter'] ?? '',
        ];

        return $opsi;
    }

    // $jenis: 'excel' atau 'pdf'
    private function prosesExportJabatan(Request $request, string $jenis)
    {
        $kode = strtoupper($jenis);
        $log  = AppLogger::getLogger('EXPORT-JABATAN-' . $kode);

        try {
            $log->info("<=== TERIMA REQUEST EXPORT JABATAN KE {$kode}: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $opsi = $this->ambilOpsiExportJabatan($request);

            $hasil = $jenis === 'pdf'
                ? $this->exportJabatanService->getExportPdfJabatan($opsi, $request->user()->user_name)
                : $this->exportJabatanService->getExportExcelJabatan($opsi, $request->user()->user_name);

            $log->info("=== BERHASIL KIRIM FILE EXPORT JABATAN {$kode}: {$hasil['jumlah']} jabatan, cakupan {$opsi['cakupan']}, bentuk {$opsi['bentuk']} ===");

            return response($hasil['isi'], 200, [
                'Content-Type'                  => $jenis === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition'           => 'attachment; filename="' . $hasil['nama'] . '"',
                'Access-Control-Expose-Headers' => 'Content-Disposition',
            ]);
        } catch (ValidationException $e) {
            $log->warning('Validasi export gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (InvalidArgumentException $e) {
            $log->warning('Export jabatan ditolak: ' . $e->getMessage());

            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $th) {
            $log->error("EXPORT JABATAN KE {$kode} GAGAL: " . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function getExportExcelJabatan(Request $request)
    {
        return $this->prosesExportJabatan($request, 'excel');
    }

    public function getExportPdfJabatan(Request $request)
    {
        return $this->prosesExportJabatan($request, 'pdf');
    }
}
