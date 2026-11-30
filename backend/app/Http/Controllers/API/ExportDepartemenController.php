<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\Controller;
use App\Service\ExportDepartemenService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExportDepartemenController extends Controller
{
    protected $exportDepartemenService;

    public function __construct(ExportDepartemenService $exportDepartemenService)
    {
        $this->exportDepartemenService = $exportDepartemenService;
    }

    private function aturanExportDepartemen(): array
    {
        $aturan = [
            'kd_perusahaan'   => ['nullable', 'string', 'exists:master_perusahaan,kd_perusahaan'],
            'kd_divisi'       => ['nullable', 'string', 'max:50'],
            'tampil_nonaktif' => ['nullable', 'in:0,1'],
            'format'          => ['nullable', 'in:terpisah,gabung'],
        ];

        return $aturan;
    }

    public function getExportExcelDepartemen(Request $request)
    {
        $log = AppLogger::getLogger('EXPORT-DEPARTEMEN-EXCEL');

        try {
            $log->info("<=== TERIMA REQUEST EXPORT DEPARTEMEN KE EXCEL: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $validated = $request->validate($this->aturanExportDepartemen());
            $format    = $validated['format'] ?? 'terpisah';

            $isiFile = $this->exportDepartemenService->getExportExcelDepartemen(
                $validated['kd_perusahaan'] ?? null,
                $validated['kd_divisi'] ?? null,
                ($validated['tampil_nonaktif'] ?? '1') === '1',
                $format,
                $request->user()->user_name
            );

            $namaFile = $format === 'gabung' ? 'daftar-departemen-gabung.xlsx' : 'daftar-departemen.xlsx';

            $respons = response($isiFile, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
            ]);

            $log->info("=== BERHASIL KIRIM FILE EXPORT DEPARTEMEN EXCEL ===");

            return $respons;
        } catch (ValidationException $e) {
            $log->warning('Validasi export gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error('EXPORT DEPARTEMEN KE EXCEL GAGAL: ' . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function getExportPdfDepartemen(Request $request)
    {
        $log = AppLogger::getLogger('EXPORT-DEPARTEMEN-PDF');

        try {
            $log->info("<=== TERIMA REQUEST EXPORT DEPARTEMEN KE PDF: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $validated = $request->validate($this->aturanExportDepartemen());
            $format    = $validated['format'] ?? 'terpisah';

            $isiFile = $this->exportDepartemenService->getExportPdfDepartemen(
                $validated['kd_perusahaan'] ?? null,
                $validated['kd_divisi'] ?? null,
                ($validated['tampil_nonaktif'] ?? '1') === '1',
                $format,
                $request->user()->user_name
            );

            $namaFile = $format === 'gabung' ? 'daftar-departemen-gabung.pdf' : 'daftar-departemen.pdf';

            $respons = response($isiFile, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
            ]);

            $log->info("=== BERHASIL KIRIM FILE EXPORT DEPARTEMEN PDF ===");

            return $respons;
        } catch (ValidationException $e) {
            $log->warning('Validasi export gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error('EXPORT DEPARTEMEN KE PDF GAGAL: ' . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }
}
