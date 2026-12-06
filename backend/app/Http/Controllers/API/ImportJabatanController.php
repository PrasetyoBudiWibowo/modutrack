<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\Controller;
use App\Service\ImportJabatanService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ImportJabatanController extends Controller
{
    protected $importJabatanService;

    public function __construct(ImportJabatanService $importJabatanService)
    {
        $this->importJabatanService = $importJabatanService;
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

    public function getTemplateImportJabatan(Request $request)
    {
        $log = AppLogger::getLogger('IMPORT-JABATAN-TEMPLATE');

        try {
            $log->info("<=== TERIMA REQUEST UNDUH TEMPLATE IMPORT JABATAN: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $isiFile = $this->importJabatanService->getTemplateImportJabatan();

            $respons = response($isiFile, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="template-import-jabatan.xlsx"',
            ]);

            $log->info("=== BERHASIL KIRIM TEMPLATE IMPORT JABATAN ===");

            return $respons;
        } catch (\Throwable $th) {
            $log->error('UNDUH TEMPLATE IMPORT JABATAN GAGAL: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function getPreviewImportJabatan(Request $request)
    {
        $log = AppLogger::getLogger('IMPORT-JABATAN-PREVIEW');

        try {
            $log->info("<=== TERIMA REQUEST PEMERIKSAAN FILE IMPORT JABATAN: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $request->validate($this->aturanFile(), $this->pesanFile());

            $file = $request->file('file');
            $log->info("file diterima: " . $file->getClientOriginalName() . " | " . $file->getSize() . " byte");

            $result = $this->importJabatanService->getPreviewImportJabatan($file->getRealPath());

            if (!$result['status']) {
                $log->warning('Pemeriksaan file ditolak: ' . $result['message']);

                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 500);
            }

            $log->info("=== BERHASIL KIRIM HASIL PEMERIKSAAN FILE IMPORT JABATAN ===");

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
            $log->error('PEMERIKSAAN FILE IMPORT JABATAN GAGAL: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function createImportJabatan(Request $request)
    {
        $log = AppLogger::getLogger('IMPORT-JABATAN-SIMPAN');

        try {
            $log->info("<=== TERIMA REQUEST SIMPAN IMPORT JABATAN: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $request->validate($this->aturanFile(), $this->pesanFile());

            $file = $request->file('file');
            $log->info("file diterima: " . $file->getClientOriginalName() . " | " . $file->getSize() . " byte");

            $result = $this->importJabatanService->createImportJabatan(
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

            $log->info("=== BERHASIL KIRIM HASIL SIMPAN IMPORT JABATAN ===");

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
            $log->error('SIMPAN IMPORT JABATAN GAGAL: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }
}
