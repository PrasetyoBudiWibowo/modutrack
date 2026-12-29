<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\UserBaruService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class UserBaruController extends Controller
{
    use RespondsWithService;

    public function __construct(private UserBaruService $service) {}

    public function createUserBaru(Request $request)
    {
        $log = AppLogger::getLogger('BUAT-USER-BARU');

        $log->info('<=== MULAI PROSES BUAT-USER-BARU =====>');

        $response = $this->execute(
            $request,
            'BUAT-USER-BARU',
            [
                'asal_akun'     => ['required', 'in:KARYAWAN,MANUAL'],
                'kd_karyawan'   => ['exclude_unless:asal_akun,KARYAWAN', 'required', 'string', 'max:50', 'exists:master_karyawan,kd_karyawan'],
                'bukti'         => ['required_if:asal_akun,MANUAL', 'nullable', 'file', 'uploaded', 'mimes:pdf', 'max:2048'],
                'user_name'     => ['required', 'string', 'regex:/^[A-Za-z\s]+$/', 'max:100'],
                'level_user_id' => ['required', 'integer', 'not_in:1', 'exists:tbl_level_user,id'],
                'email'         => ['nullable', 'email', 'max:150'],
                'password'      => ['nullable', 'string', 'max:72'],
            ],
            [
                'asal_akun.required'     => 'Pilih sumber akun: dari karyawan atau manual',
                'asal_akun.in'           => 'Sumber akun tidak valid',
                'kd_karyawan.required'   => 'Karyawan harus dipilih',
                'kd_karyawan.exists'     => 'Karyawan tidak ditemukan',
                'bukti.required_if'      => 'Berkas bukti wajib diunggah untuk user yang bukan dari karyawan',
                'bukti.file'             => 'Berkas bukti tidak valid',
                'bukti.uploaded'         => 'Berkas bukti gagal diunggah. Pastikan ukurannya maksimal 2 MB',
                'bukti.mimes'            => 'Berkas bukti harus berformat PDF',
                'bukti.max'              => 'Ukuran berkas bukti maksimal 2 MB',
                'user_name.required'     => 'User name tidak boleh kosong',
                'user_name.regex'        => 'User name hanya boleh mengandung huruf dan spasi',
                'level_user_id.required' => 'Level user harus dipilih',
                'level_user_id.not_in'   => 'Level super admin tidak dapat diberikan dari halaman ini',
                'level_user_id.exists'   => 'Level user tidak ditemukan',
                'email.email'            => 'Format email tidak valid',
                'password.max'           => 'Password maksimal 72 karakter',
            ],
            function ($validated, $actor) use ($log) {
                $log->info('<=== LOLOS LANGKAH CEK KE-1 (VALIDASI INPUT) =====>');

                $hasil = $this->service->createUserBaru($validated, $actor);

                $log->info('<=== PROSES DI SERVICE SELESAI =====>');

                return $hasil;
            },
        );

        $log->info('<=== BUAT-USER-BARU SELESAI =====>');

        return $response;
    }

    public function karyawanTersedia()
    {
        $log = AppLogger::getLogger('DAFTAR-KARYAWAN-TERSEDIA');

        $log->info('<=== MULAI PROSES DAFTAR-KARYAWAN-TERSEDIA =====>');
        $log->info('<=== MULAI MASUK UserBaruService =====>');

        $hasil = $this->service->karyawanTersedia();

        $log->info('<=== PROSES DI SERVICE SELESAI =====>');
        $log->info('<=== DAFTAR-KARYAWAN-TERSEDIA SELESAI =====>');

        return response()->json($hasil);
    }

    /** Menampilkan PDF bukti keabsahan akun. Hanya untuk super admin (grup rute level:1). */
    public function bukti(Request $request)
    {
        $log = AppLogger::getLogger('LIHAT-BUKTI-USER');

        $log->info('<=== MULAI PROSES LIHAT-BUKTI-USER =====>');

        try {
            $kdUser = Crypt::decryptString((string) $request->query('kd_user'));
        } catch (DecryptException) {
            $log->warning('<=== LIHAT-BUKTI-USER DITOLAK: KD USER TIDAK VALID =====>');

            return response()->json(['status' => false, 'message' => 'User tidak valid'], 422);
        }

        $log->info('<=== LOLOS LANGKAH CEK KE-1 (KD USER VALID) =====>');
        $log->info('<=== MULAI MASUK UserBaruService =====>');

        $lokasi = $this->service->lokasiBukti($kdUser);

        $log->info('<=== PROSES DI SERVICE SELESAI =====>');

        if (!$lokasi) {
            $log->warning('<=== LIHAT-BUKTI-USER DITOLAK: BERKAS BUKTI TIDAK DITEMUKAN (' . $kdUser . ') =====>');

            return response()->json(['status' => false, 'message' => 'Berkas bukti tidak ditemukan'], 404);
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(UserBaruService::DISK);

        $log->info('<=== LIHAT-BUKTI-USER SELESAI (' . $kdUser . ' | OLEH ' . $request->user()->user_name . ') =====>');

        return $disk->response(
            $lokasi['path'],
            'bukti-' . $kdUser . '.pdf',
            ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff'],
            'inline',
        );
    }
}
