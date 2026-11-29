<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\Controller;
use App\Service\ExportDivisiService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExportDivisiController extends Controller
{
    protected $exportDivisiService;

    public function __construct(ExportDivisiService $exportDivisiService)
    {
        $this->exportDivisiService = $exportDivisiService;
    }

    private function aturanExportDivisi(): array
    {
        $aturan = [
            'kd_perusahaan'   => ['nullable', 'string', 'exists:master_perusahaan,kd_perusahaan'],
            'tampil_nonaktif' => ['nullable', 'in:0,1'],
            'format'          => ['nullable', 'in:terpisah,gabung'],
        ];

        return $aturan;
    }

    public function getExportExcelDivisi(Request $request)
    {
        $log = AppLogger::getLogger('EXPORT-DIVISI-EXCEL');

        try {
            $log->info("<=== TERIMA REQUEST EXPORT DIVISI KE EXCEL: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $validated = $request->validate($this->aturanExportDivisi());
            $format    = $validated['format'] ?? 'terpisah';

            $isiFile = $this->exportDivisiService->getExportExcelDivisi(
                $validated['kd_perusahaan'] ?? null,
                ($validated['tampil_nonaktif'] ?? '1') === '1',
                $format,
                $request->user()->user_name
            );

            $namaFile = $format === 'gabung' ? 'daftar-divisi-gabung.xlsx' : 'daftar-divisi.xlsx';

            $respons = response($isiFile, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
            ]);

            $log->info("=== BERHASIL KIRIM FILE EXPORT DIVISI EXCEL ===");

            return $respons;
        } catch (ValidationException $e) {
            $log->warning('Validasi export gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error('EXPORT DIVISI KE EXCEL GAGAL: ' . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function getExportPdfDivisi(Request $request)
    {
        $log = AppLogger::getLogger('EXPORT-DIVISI-PDF');

        try {
            $log->info("<=== TERIMA REQUEST EXPORT DIVISI KE PDF: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $validated = $request->validate($this->aturanExportDivisi());
            $format    = $validated['format'] ?? 'terpisah';

            $isiFile = $this->exportDivisiService->getExportPdfDivisi(
                $validated['kd_perusahaan'] ?? null,
                ($validated['tampil_nonaktif'] ?? '1') === '1',
                $format,
                $request->user()->user_name
            );

            $namaFile = $format === 'gabung' ? 'daftar-divisi-gabung.pdf' : 'daftar-divisi.pdf';

            $respons = response($isiFile, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
            ]);

            $log->info("=== BERHASIL KIRIM FILE EXPORT DIVISI PDF ===");

            return $respons;
        } catch (ValidationException $e) {
            $log->warning('Validasi export gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error('EXPORT DIVISI KE PDF GAGAL: ' . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }
}
