<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\Controller;
use App\Service\ImportDepartemenService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ImportDepartemenController extends Controller
{
    protected $importDepartemenService;

    public function __construct(ImportDepartemenService $importDepartemenService)
    {
        $this->importDepartemenService = $importDepartemenService;
    }

    private function aturanFile(): array
    {
        $aturan = [
            'file' => ['required', 'file', 'mimes:xlsx', 'max:2048'],
        ];

        return $aturan;
    }

    private function pesanFile(): array
    {
        $pesan = [
            'file.required' => 'File Excel harus dipilih',
            'file.file'     => 'File tidak valid',
            'file.mimes'    => 'File harus berformat .xlsx',
            'file.max'      => 'Ukuran file maksimal 2 MB',
        ];

        return $pesan;
    }

    public function getTemplateImportDepartemen(Request $request)
    {
        $log = AppLogger::getLogger('IMPORT-DEPARTEMEN-TEMPLATE');

        try {
            $log->info("<=== TERIMA REQUEST UNDUH TEMPLATE IMPORT DEPARTEMEN: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $isiFile = $this->importDepartemenService->getTemplateImportDepartemen();

            $respons = response($isiFile, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="template-import-departemen.xlsx"',
            ]);

            $log->info("=== BERHASIL KIRIM TEMPLATE IMPORT DEPARTEMEN ===");

            return $respons;
        } catch (\Throwable $th) {
            $log->error('UNDUH TEMPLATE IMPORT DEPARTEMEN GAGAL: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function getPreviewImportDepartemen(Request $request)
    {
        $log = AppLogger::getLogger('IMPORT-DEPARTEMEN-PREVIEW');

        try {
            $log->info("<=== TERIMA REQUEST PEMERIKSAAN FILE IMPORT DEPARTEMEN: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $request->validate($this->aturanFile(), $this->pesanFile());

            $file = $request->file('file');
            $log->info("file diterima: " . $file->getClientOriginalName() . " | " . $file->getSize() . " byte");

            $result = $this->importDepartemenService->getPreviewImportDepartemen($file->getRealPath());

            if (!$result['status']) {
                $log->warning('Pemeriksaan file ditolak: ' . $result['message']);

                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 500);
            }

            $log->info("=== BERHASIL KIRIM HASIL PEMERIKSAAN FILE IMPORT DEPARTEMEN ===");

            return response()->json([
                'status'  => true,
                'message' => 'Pemeriksaan file selesai',
                'data'    => $result['data'],
            ]);
        } catch (ValidationException $e) {
            $log->warning('Validasi file gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json([
                'status'  => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            $log->error('PEMERIKSAAN FILE IMPORT DEPARTEMEN GAGAL: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function createImportDepartemen(Request $request)
    {
        $log = AppLogger::getLogger('IMPORT-DEPARTEMEN-SIMPAN');

        try {
            $log->info("<=== TERIMA REQUEST SIMPAN IMPORT DEPARTEMEN: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $request->validate($this->aturanFile(), $this->pesanFile());

            $file = $request->file('file');
            $log->info("file diterima: " . $file->getClientOriginalName() . " | " . $file->getSize() . " byte");

            $result = $this->importDepartemenService->createImportDepartemen(
                $file->getRealPath(),
                $request->user()->user_name
            );

            if (!$result['status']) {
                $log->warning('Simpan import ditolak: ' . $result['message']);

                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 500);
            }

            $log->info("=== BERHASIL KIRIM HASIL SIMPAN IMPORT DEPARTEMEN ===");

            return response()->json([
                'status'  => true,
                'message' => $result['message'],
                'data'    => $result['data'] ?? null,
            ]);
        } catch (ValidationException $e) {
            $log->warning('Validasi file gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json([
                'status'  => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            $log->error('SIMPAN IMPORT DEPARTEMEN GAGAL: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }
}
