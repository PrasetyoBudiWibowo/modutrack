<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\UserPermintaanService;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/** Permintaan akun manual (tanpa karyawan): buat, daftar, setujui, tolak, dan perpanjang masa berlaku. */
class UserPermintaanController extends Controller
{
    use RespondsWithService;

    public function __construct(private UserPermintaanService $service) {}

    private function proses(Request $request, string $nama, array $aturan, array $pesan, Closure $panggil)
    {
        $log = AppLogger::getLogger($nama);

        $log->info('<=== MULAI PROSES ' . $nama . ' =====>');

        $response = $this->execute($request, $nama, $aturan, $pesan, function ($validated, $actor) use ($log, $panggil) {
            $log->info('<=== LOLOS LANGKAH CEK KE-1 (VALIDASI INPUT) =====>');

            $hasil = $panggil($validated, $actor);

            $log->info('<=== PROSES DI SERVICE SELESAI =====>');

            return $hasil;
        });

        $log->info('<=== ' . $nama . ' SELESAI =====>');

        return $response;
    }

    public function buat(Request $request)
    {
        return $this->proses(
            $request,
            'BUAT-PERMINTAAN-AKUN',
            [
                'user_name'                     => ['required', 'string', 'regex:/^[A-Za-z\s]+$/', 'max:100'],
                'level_user_id'                 => ['required', 'integer', 'not_in:1', 'exists:tbl_level_user,id'],
                'email'                         => ['nullable', 'email', 'max:150'],
                'kd_perusahaan'                 => ['required', 'string', 'max:50', 'exists:master_perusahaan,kd_perusahaan'],
                'kd_karyawan_penanggung_jawab'  => ['required', 'string', 'max:50', 'exists:master_karyawan,kd_karyawan'],
                'alasan'                        => ['required', 'string', 'min:10', 'max:500'],
                'masa_berlaku_hari'             => ['required', 'integer', 'between:1,365'],
                'bukti'                         => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
            ],
            [
                'user_name.required'                    => 'User name tidak boleh kosong',
                'user_name.regex'                       => 'User name hanya boleh mengandung huruf dan spasi',
                'level_user_id.required'                => 'Level user harus dipilih',
                'level_user_id.not_in'                  => 'Level super admin tidak dapat diberikan dari halaman ini',
                'level_user_id.exists'                  => 'Level user tidak ditemukan',
                'email.email'                           => 'Format email tidak valid',
                'kd_perusahaan.required'                => 'Perusahaan harus dipilih',
                'kd_perusahaan.exists'                  => 'Perusahaan tidak ditemukan',
                'kd_karyawan_penanggung_jawab.required' => 'Penanggung jawab harus dipilih',
                'kd_karyawan_penanggung_jawab.exists'   => 'Penanggung jawab tidak ditemukan',
                'alasan.required'                       => 'Alasan pembuatan akun wajib diisi',
                'alasan.string'                         => 'Alasan pembuatan akun wajib diisi',
                'alasan.min'                            => 'Alasan pembuatan akun minimal 10 karakter',
                'alasan.max'                            => 'Alasan pembuatan akun maksimal 500 karakter',
                'masa_berlaku_hari.required'            => 'Masa berlaku wajib diisi',
                'masa_berlaku_hari.integer'             => 'Masa berlaku harus berupa angka hari',
                'masa_berlaku_hari.between'             => 'Masa berlaku harus antara 1 dan 365 hari',
                'bukti.required'                        => 'Berkas bukti wajib diunggah untuk akun tanpa karyawan',
                'bukti.file'                            => 'Berkas bukti tidak valid',
                'bukti.uploaded'                        => 'Berkas bukti gagal diunggah. Pastikan ukurannya maksimal 2 MB',
                'bukti.mimes'                           => 'Berkas bukti harus berformat PDF',
                'bukti.max'                             => 'Ukuran berkas bukti maksimal 2 MB',
            ],
            fn($v, $actor) => $this->service->buat($v, $actor),
        );
    }

    public function daftar(Request $request)
    {
        $log = AppLogger::getLogger('DAFTAR-PERMINTAAN-AKUN');

        $log->info('<=== MULAI PROSES DAFTAR-PERMINTAAN-AKUN =====>');

        $validated = $request->validate(['status' => ['nullable', 'in:MENUNGGU,DISETUJUI,DITOLAK']]);

        $log->info('<=== LOLOS LANGKAH CEK KE-1 (VALIDASI INPUT) =====>');
        $log->info('<=== MULAI MASUK UserPermintaanService =====>');

        $hasil = $this->service->daftar($request->user(), $validated['status'] ?? null);

        $log->info('<=== PROSES DI SERVICE SELESAI =====>');
        $log->info('<=== DAFTAR-PERMINTAAN-AKUN SELESAI =====>');

        return response()->json($hasil);
    }

    public function opsi()
    {
        $log = AppLogger::getLogger('OPSI-PERMINTAAN-AKUN');

        $log->info('<=== MULAI PROSES OPSI-PERMINTAAN-AKUN =====>');
        $log->info('<=== MULAI MASUK UserPermintaanService =====>');

        $hasil = $this->service->opsi();

        $log->info('<=== PROSES DI SERVICE SELESAI =====>');
        $log->info('<=== OPSI-PERMINTAAN-AKUN SELESAI =====>');

        return response()->json($hasil);
    }

    public function setujui(Request $request)
    {
        return $this->proses(
            $request,
            'SETUJUI-PERMINTAAN-AKUN',
            ['kd_permintaan' => ['required', 'string', 'max:50']],
            ['kd_permintaan.required' => 'Permintaan harus dipilih'],
            fn($v, $actor) => $this->service->setujui($v['kd_permintaan'], $actor),
        );
    }

    public function tolak(Request $request)
    {
        return $this->proses(
            $request,
            'TOLAK-PERMINTAAN-AKUN',
            [
                'kd_permintaan' => ['required', 'string', 'max:50'],
                'catatan'       => ['required', 'string', 'min:5', 'max:500'],
            ],
            [
                'kd_permintaan.required' => 'Permintaan harus dipilih',
                'catatan.required'       => 'Alasan penolakan wajib diisi',
                'catatan.string'         => 'Alasan penolakan wajib diisi',
                'catatan.min'            => 'Alasan penolakan minimal 5 karakter',
                'catatan.max'            => 'Alasan penolakan maksimal 500 karakter',
            ],
            fn($v, $actor) => $this->service->tolak($v['kd_permintaan'], $v['catatan'], $actor),
        );
    }

    public function perpanjang(Request $request)
    {
        return $this->proses(
            $request,
            'PERPANJANG-AKUN',
            [
                'kd_user'        => ['required', 'string'],
                'berlaku_sampai' => ['required', 'date_format:Y-m-d'],
            ],
            [
                'kd_user.required'           => 'User harus dipilih',
                'berlaku_sampai.required'    => 'Tanggal berlaku wajib diisi',
                'berlaku_sampai.date_format' => 'Format tanggal harus TTTT-BB-HH',
            ],
            function ($v, $actor) {
                try {
                    $kdUser = Crypt::decryptString($v['kd_user']);
                } catch (DecryptException) {
                    return ['status' => false, 'code' => 422, 'message' => 'User tidak valid'];
                }

                return $this->service->perpanjang($kdUser, $v['berlaku_sampai'], $actor);
            },
        );
    }
}
