<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\Controller;
use App\Service\DepartemenService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DepartemenController extends Controller
{
    protected $departemenService;

    public function __construct(DepartemenService $departemenService)
    {
        $this->departemenService = $departemenService;
    }

    private function buatBalasan(array $result)
    {
        if (!$result['status']) {
            $balasanGagal = response()->json([
                'status'  => false,
                'message' => $result['message'],
            ], $result['code'] ?? 500);

            return $balasanGagal;
        }

        $balasanBerhasil = response()->json([
            'status'  => true,
            'message' => $result['message'],
            'data'    => $result['data'] ?? null,
        ]);

        return $balasanBerhasil;
    }

    public function getAllDepartemen(Request $request)
    {
        $data = $this->departemenService->getAllDepartemen($request->query('kd_perusahaan'));

        return response()->json([
            'status'  => true,
            'message' => 'Data departemen berhasil diambil',
            'data'    => $data,
        ]);
    }

    public function getOpsiPerusahaan()
    {
        $data = $this->departemenService->getOpsiPerusahaan();

        return response()->json([
            'status'  => true,
            'message' => 'Data perusahaan berhasil diambil',
            'data'    => $data,
        ]);
    }

    public function getOpsiDivisi(Request $request)
    {
        $data = $this->departemenService->getOpsiDivisi($request->query('kd_perusahaan'));

        return response()->json([
            'status'  => true,
            'message' => 'Data divisi berhasil diambil',
            'data'    => $data,
        ]);
    }

    public function getRiwayatDepartemen(string $kdDepartemen)
    {
        $data = $this->departemenService->getRiwayatDepartemen($kdDepartemen);

        if ($data === null) {
            return response()->json([
                'status'  => false,
                'message' => 'Departemen tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Riwayat departemen berhasil diambil',
            'data'    => $data,
        ]);
    }

    public function createDepartemen(Request $request)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-BUAT');

        try {
            $log->info("<=== TERIMA REQUEST BUAT DEPARTEMEN: " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $validated = $request->validate([
                'kd_perusahaan'   => ['required', 'string', 'exists:master_perusahaan,kd_perusahaan'],
                'kd_divisi'       => ['nullable', 'string', 'exists:master_divisi,kd_divisi'],
                'kd_induk'        => ['nullable', 'string', 'exists:master_departemen,kd_departemen'],
                'kode'            => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
                'nama_departemen' => ['required', 'string', 'max:150'],
                'keterangan'      => ['nullable', 'string', 'max:500'],
            ], [
                'kd_perusahaan.required'   => 'Perusahaan harus dipilih',
                'kd_perusahaan.exists'     => 'Perusahaan tidak ditemukan',
                'kd_divisi.exists'         => 'Divisi tidak ditemukan',
                'kd_induk.exists'          => 'Induk departemen tidak ditemukan',
                'kode.required'            => 'Kode departemen tidak boleh kosong',
                'kode.max'                 => 'Kode departemen maksimal 30 karakter',
                'kode.regex'               => 'Kode departemen hanya boleh huruf, angka, dan tanda hubung',
                'nama_departemen.required' => 'Nama departemen tidak boleh kosong',
                'nama_departemen.max'      => 'Nama departemen maksimal 150 karakter',
                'keterangan.max'           => 'Keterangan maksimal 500 karakter',
            ]);

            $result = $this->departemenService->createDepartemen($validated, $request->user()->user_name);

            return $this->buatBalasan($result);
        } catch (ValidationException $e) {
            $log->warning('Validasi buat departemen gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error('BUAT DEPARTEMEN GAGAL: ' . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function updateDepartemen(Request $request, string $kdDepartemen)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-UBAH');

        try {
            $log->info("<=== TERIMA REQUEST UBAH DEPARTEMEN " . $kdDepartemen . ": " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $validated = $request->validate([
                'kode'            => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
                'nama_departemen' => ['required', 'string', 'max:150'],
                'keterangan'      => ['nullable', 'string', 'max:500'],
                'tgl_berlaku'     => ['nullable', 'date'],
                'alasan'          => ['nullable', 'string', 'max:500'],
            ], [
                'kode.required'            => 'Kode departemen tidak boleh kosong',
                'kode.max'                 => 'Kode departemen maksimal 30 karakter',
                'kode.regex'               => 'Kode departemen hanya boleh huruf, angka, dan tanda hubung',
                'nama_departemen.required' => 'Nama departemen tidak boleh kosong',
                'nama_departemen.max'      => 'Nama departemen maksimal 150 karakter',
                'keterangan.max'           => 'Keterangan maksimal 500 karakter',
            ]);

            $result = $this->departemenService->updateDepartemen($kdDepartemen, $validated, $request->user()->user_name);

            return $this->buatBalasan($result);
        } catch (ValidationException $e) {
            $log->warning('Validasi ubah departemen gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error('UBAH DEPARTEMEN GAGAL: ' . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function updateIndukDepartemen(Request $request, string $kdDepartemen)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-PINDAH-INDUK');

        try {
            $log->info("<=== TERIMA REQUEST PINDAH INDUK DEPARTEMEN " . $kdDepartemen . ": " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $validated = $request->validate([
                'kd_induk'    => ['nullable', 'string', 'exists:master_departemen,kd_departemen'],
                'tgl_berlaku' => ['required', 'date'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ], [
                'kd_induk.exists'      => 'Induk baru tidak ditemukan',
                'tgl_berlaku.required' => 'Tanggal berlaku harus diisi',
                'alasan.max'           => 'Alasan maksimal 500 karakter',
            ]);

            $result = $this->departemenService->updateIndukDepartemen($kdDepartemen, $validated, $request->user()->user_name);

            return $this->buatBalasan($result);
        } catch (ValidationException $e) {
            $log->warning('Validasi pindah induk departemen gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error('PINDAH INDUK DEPARTEMEN GAGAL: ' . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function updateDivisiDepartemen(Request $request, string $kdDepartemen)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-PINDAH-DIVISI');

        try {
            $log->info("<=== TERIMA REQUEST PINDAH DIVISI DEPARTEMEN " . $kdDepartemen . ": " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $validated = $request->validate([
                'kd_divisi'   => ['nullable', 'string', 'exists:master_divisi,kd_divisi'],
                'tgl_berlaku' => ['required', 'date'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ], [
                'kd_divisi.exists'     => 'Divisi baru tidak ditemukan',
                'tgl_berlaku.required' => 'Tanggal berlaku harus diisi',
                'alasan.max'           => 'Alasan maksimal 500 karakter',
            ]);

            $result = $this->departemenService->updateDivisiDepartemen($kdDepartemen, $validated, $request->user()->user_name);

            return $this->buatBalasan($result);
        } catch (ValidationException $e) {
            $log->warning('Validasi pindah divisi departemen gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error('PINDAH DIVISI DEPARTEMEN GAGAL: ' . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function toggleStatusDepartemen(Request $request, string $kdDepartemen)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-STATUS');

        try {
            $log->info("<=== TERIMA REQUEST UBAH STATUS DEPARTEMEN " . $kdDepartemen . ": " . $request->user()->user_name . " | IP " . $request->ip() . " =====>");

            $validated = $request->validate([
                'tgl_berlaku' => ['required', 'date'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ], [
                'tgl_berlaku.required' => 'Tanggal berlaku harus diisi',
                'alasan.max'           => 'Alasan maksimal 500 karakter',
            ]);

            $result = $this->departemenService->toggleStatusDepartemen($kdDepartemen, $validated, $request->user()->user_name);

            return $this->buatBalasan($result);
        } catch (ValidationException $e) {
            $log->warning('Validasi ubah status departemen gagal: ' . collect($e->errors())->flatten()->first());

            return response()->json(['status' => false, 'errors' => $e->errors()], 422);
        } catch (\Throwable $th) {
            $log->error('UBAH STATUS DEPARTEMEN GAGAL: ' . $th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }
}
