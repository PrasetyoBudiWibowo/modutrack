<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\Controller;
use App\Service\DivisiService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DivisiController extends Controller
{
    protected $divisiService;

    public function __construct(DivisiService $divisiService)
    {
        $this->divisiService = $divisiService;
    }

    public function getAllDivisi(Request $request)
    {
        $data = $this->divisiService->getAllDivisi($request->query('kd_perusahaan'));

        return response()->json([
            'status'  => true,
            'message' => 'Data divisi berhasil diambil',
            'data'    => $data,
        ]);
    }

    public function getOpsiPerusahaan()
    {
        $data = $this->divisiService->getOpsiPerusahaan();

        return response()->json([
            'status'  => true,
            'message' => 'Data perusahaan berhasil diambil',
            'data'    => $data,
        ]);
    }

    public function getRiwayatDivisi(string $kdDivisi)
    {
        $data = $this->divisiService->getRiwayatDivisi($kdDivisi);

        if ($data === null) {
            return response()->json([
                'status'  => false,
                'message' => 'Divisi tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Riwayat divisi berhasil diambil',
            'data'    => $data,
        ]);
    }

    public function createDivisi(Request $request)
    {
        $log = AppLogger::getLogger('createDivisi');

        try {
            $validated = $request->validate([
                'kd_perusahaan' => ['required', 'string', 'exists:master_perusahaan,kd_perusahaan'],
                'kd_induk'      => ['nullable', 'string', 'exists:master_divisi,kd_divisi'],
                'kode'          => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
                'nama_divisi'   => ['required', 'string', 'max:150'],
                'keterangan'    => ['nullable', 'string', 'max:500'],
            ], [
                'kd_perusahaan.required' => 'Perusahaan harus dipilih',
                'kd_perusahaan.exists'   => 'Perusahaan tidak ditemukan',
                'kd_induk.exists'        => 'Induk divisi tidak ditemukan',
                'kode.required'          => 'Kode divisi tidak boleh kosong',
                'kode.max'               => 'Kode divisi maksimal 30 karakter',
                'kode.regex'             => 'Kode divisi hanya boleh huruf, angka, dan tanda hubung',
                'nama_divisi.required'   => 'Nama divisi tidak boleh kosong',
                'nama_divisi.max'        => 'Nama divisi maksimal 150 karakter',
                'keterangan.max'         => 'Keterangan maksimal 500 karakter',
            ]);

            $result = $this->divisiService->createDivisi(
                $validated,
                $request->user()->user_name
            );

            if (!$result['status']) {
                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 500);
            }

            return response()->json([
                'status'  => true,
                'message' => $result['message'],
                'data'    => $result['data'] ?? null,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            $log->error($th->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan pada server',
            ], 500);
        }
    }

    public function updateDivisi(Request $request, string $kdDivisi)
    {
        $log = AppLogger::getLogger('updateDivisi');

        try {
            $validated = $request->validate([
                'kode'        => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
                'nama_divisi' => ['required', 'string', 'max:150'],
                'keterangan'  => ['nullable', 'string', 'max:500'],
                'tgl_berlaku' => ['nullable', 'date'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ], [
                'kode.required'        => 'Kode divisi tidak boleh kosong',
                'kode.max'             => 'Kode divisi maksimal 30 karakter',
                'kode.regex'           => 'Kode divisi hanya boleh huruf, angka, dan tanda hubung',
                'nama_divisi.required' => 'Nama divisi tidak boleh kosong',
                'nama_divisi.max'      => 'Nama divisi maksimal 150 karakter',
                'keterangan.max'       => 'Keterangan maksimal 500 karakter',
            ]);

            $result = $this->divisiService->updateDivisi(
                $kdDivisi,
                $validated,
                $request->user()->user_name
            );

            if (!$result['status']) {
                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 500);
            }

            return response()->json(['status' => true, 'message' => $result['message']]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error($th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function updateIndukDivisi(Request $request, string $kdDivisi)
    {
        $log = AppLogger::getLogger('updateIndukDivisi');

        try {
            $validated = $request->validate([
                'kd_induk'    => ['nullable', 'string', 'exists:master_divisi,kd_divisi'],
                'tgl_berlaku' => ['required', 'date'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ], [
                'kd_induk.exists'      => 'Induk baru tidak ditemukan',
                'tgl_berlaku.required' => 'Tanggal berlaku harus diisi',
                'alasan.max'           => 'Alasan maksimal 500 karakter',
            ]);

            $result = $this->divisiService->updateIndukDivisi(
                $kdDivisi,
                $validated,
                $request->user()->user_name
            );

            if (!$result['status']) {
                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 500);
            }

            return response()->json(['status' => true, 'message' => $result['message']]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error($th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function toggleStatusDivisi(Request $request, string $kdDivisi)
    {
        $log = AppLogger::getLogger('toggleStatusDivisi');

        try {
            $validated = $request->validate([
                'tgl_berlaku' => ['required', 'date'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ], [
                'tgl_berlaku.required' => 'Tanggal berlaku harus diisi',
                'alasan.max'           => 'Alasan maksimal 500 karakter',
            ]);

            $result = $this->divisiService->toggleStatusDivisi(
                $kdDivisi,
                $validated,
                $request->user()->user_name
            );

            if (!$result['status']) {
                return response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 500);
            }

            return response()->json(['status' => true, 'message' => $result['message']]);
        } catch (ValidationException $e) {
            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error($th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }
}
