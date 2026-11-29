<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\Controller;
use App\Service\ImportDivisiService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ImportDivisiController extends Controller
{
    protected $importDivisiService;

    public function __construct(ImportDivisiService $importDivisiService)
    {
        $this->importDivisiService = $importDivisiService;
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

    public function getTemplateImportDivisi(Request $request)
    {
        $log = AppLogger::getLogger('IMPORT-DIVISI-TEMPLATE');

        try {
            $log->info("<=== TERIMA REQUEST UNDUH TEMPLATE IMPORT DIVISI: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $isiFile = $this->importDivisiService->getTemplateImportDivisi();

            $respons = response($isiFile, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="template-import-divisi.xlsx"',
            ]);

            $log->info("=== BERHASIL KIRIM TEMPLATE IMPORT DIVISI ===");

            return $respons;
        } catch (\Throwable $th) {
            $log->error('UNDUH TEMPLATE IMPORT DIVISI GAGAL: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function getPreviewImportDivisi(Request $request)
    {
        $log = AppLogger::getLogger('IMPORT-DIVISI-PREVIEW');

        try {
            $log->info("<=== TERIMA REQUEST PEMERIKSAAN FILE IMPORT DIVISI: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $request->validate($this->aturanFile(), $this->pesanFile());

            $file = $request->file('file');
            $log->info("file diterima: " . $file->getClientOriginalName() . " | " . $file->getSize() . " byte");

            $result = $this->importDivisiService->getPreviewImportDivisi($file->getRealPath());

            if (!$result['status']) {
                $log->warning('Pemeriksaan file ditolak: ' . $result['message']);

                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 500);
            }

            $log->info("=== BERHASIL KIRIM HASIL PEMERIKSAAN FILE IMPORT DIVISI ===");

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
            $log->error('PEMERIKSAAN FILE IMPORT DIVISI GAGAL: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function createImportDivisi(Request $request)
    {
        $log = AppLogger::getLogger('IMPORT-DIVISI-SIMPAN');

        try {
            $log->info("<=== TERIMA REQUEST SIMPAN IMPORT DIVISI: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $request->validate($this->aturanFile(), $this->pesanFile());

            $file = $request->file('file');
            $log->info("file diterima: " . $file->getClientOriginalName() . " | " . $file->getSize() . " byte");

            $result = $this->importDivisiService->createImportDivisi(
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

            $log->info("=== BERHASIL KIRIM HASIL SIMPAN IMPORT DIVISI ===");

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
            $log->error('SIMPAN IMPORT DIVISI GAGAL: ' . $th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }
}
