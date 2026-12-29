<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\MasterKaryawan;
use App\Models\tbl_level_user;
use App\Models\tbl_user;
use App\Models\UserBukti;
use App\Service\Concerns\BantuanKaryawan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\RunsInTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserBaruService
{
    use GeneratesAuditData, RunsInTransaction, BantuanKaryawan;

    public const DISK = 'local';

    private const MAKS_BUKTI_BYTE = 2 * 1024 * 1024;

    public function __construct(
        private KebijakanPasswordService $kebijakanPassword,
        private PengaturanKeamananService $pengaturanKeamanan,
    ) {}

    private function disk()
    {
        return Storage::disk(self::DISK);
    }

    private function generateKdUserBaru(): string
    {
        $prefix = 'USR-' . now('Asia/Jakarta')->format('Ym') . '-';

        $userTerakhir = tbl_user::where('kd_user', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_user', 'DESC')
            ->first();

        $nomorBaru = $userTerakhir ? intval(substr($userTerakhir->kd_user, -4)) + 1 : 0;

        return $prefix . str_pad($nomorBaru, 4, '0', STR_PAD_LEFT);
    }

    /** Usulan user name dari nama karyawan: huruf kapital dan spasi saja. */
    private function saranUserName(string $nama): string
    {
        $bersih = preg_replace('/[^A-Z\s]/', '', strtoupper(Str::ascii($nama))) ?? '';
        $bersih = trim(preg_replace('/\s+/', ' ', $bersih) ?? '');

        return mb_substr($bersih, 0, 100);
    }

    private function periksaBukti(UploadedFile $file): void
    {
        $this->pastikan($file->isValid(), 'Berkas bukti gagal diunggah');
        $this->pastikan((int) $file->getSize() <= self::MAKS_BUKTI_BYTE, 'Ukuran berkas bukti maksimal 2 MB');

        $lokasi = (string) $file->getRealPath();

        $this->pastikan(
            (new \finfo(FILEINFO_MIME_TYPE))->file($lokasi) === 'application/pdf',
            'Berkas bukti harus berformat PDF',
        );

        // Tanda tangan PDF harus ada di awal file; menolak file lain yang hanya menyamar
        $kepala = (string) file_get_contents($lokasi, false, null, 0, 1024);
        $this->pastikan(str_contains($kepala, '%PDF-'), 'File PDF tidak valid');
    }

    /** Karyawan aktif yang belum punya akun dan belum keluar. */
    public function karyawanTersedia(): array
    {
        $data = MasterKaryawan::query()
            ->where('status', 'AKTIF')
            ->whereNull('kd_user')
            ->where(fn($q) => $q->whereNull('status_kerja')->orWhere('status_kerja', '!=', 'KELUAR'))
            ->orderBy('nama_lengkap')
            ->limit(1000)
            ->get(['kd_karyawan', 'nomor_induk', 'nama_lengkap', 'status_kerja'])
            ->map(fn($k) => [
                'kd_karyawan'     => $k->kd_karyawan,
                'nomor_induk'     => $k->nomor_induk,
                'nama_lengkap'    => $k->nama_lengkap,
                'status_kerja'    => $k->status_kerja,
                'saran_user_name' => $this->saranUserName($k->nama_lengkap),
            ])
            ->all();

        return ['status' => true, 'message' => 'Data karyawan berhasil diambil', 'data' => $data];
    }

    /** @return array{path:string,nama:string}|null */
    public function lokasiBukti(string $kdUser): ?array
    {
        $bukti = UserBukti::where('kd_user', $kdUser)->orderByDesc('kd_bukti')->first();

        if (!$bukti || !$this->disk()->exists($bukti->path)) {
            return null;
        }

        return ['path' => $bukti->path, 'nama' => $bukti->nama_file_asli];
    }

    public function createUserBaru(array $data, $actor): array
    {
        $log = AppLogger::getLogger('BUAT-USER-BARU');

        $log->info('<=== MULAI MASUK UserBaruService =====>');

        $dariKaryawan = ($data['asal_akun'] ?? '') === 'KARYAWAN';
        $bukti        = $data['bukti'] ?? null; // wajib bila manual, opsional bila dari karyawan
        $pathBukti    = null;

        $hasil = $this->transaksi('createUserBaru', function () use ($data, $actor, $dariKaryawan, $bukti, &$pathBukti, $log) {
            $userName = strtoupper(trim($data['user_name']));
            $levelId  = (int) $data['level_user_id'];

            $this->pastikan($levelId !== 1, 'Level super admin tidak dapat diberikan dari halaman ini');
            $this->pastikan(tbl_level_user::where('id', $levelId)->exists(), 'Level user tidak ditemukan');
            $log->info('<=== LOLOS LANGKAH CEK KE-2 (LEVEL USER) =====>');

            $this->pastikan(
                !tbl_user::whereRaw('UPPER(user_name) = ?', [$userName])->exists(),
                'User name sudah digunakan',
            );
            $log->info('<=== LOLOS LANGKAH CEK KE-3 (USER NAME BELUM DIPAKAI) =====>');

            $karyawan = null;

            if ($dariKaryawan) {
                $karyawan = $this->ambilKaryawanTerkunci((string) $data['kd_karyawan']);

                $this->pastikan(!$karyawan->kd_user, 'Karyawan ini sudah memiliki akun');
                $this->pastikan($karyawan->status_kerja !== 'KELUAR', 'Karyawan ini sudah keluar, akun tidak dapat dibuat');
                $log->info('<=== LOLOS LANGKAH CEK KE-4 (DATA KARYAWAN: ' . $karyawan->kd_karyawan . ') =====>');
            } else {
                $this->pastikan($bukti instanceof UploadedFile, 'Berkas bukti wajib diunggah untuk user yang bukan dari karyawan');
                $log->info('<=== LOLOS LANGKAH CEK KE-4 (BERKAS BUKTI ADA) =====>');
            }

            if ($bukti instanceof UploadedFile) {
                $this->periksaBukti($bukti);
                $log->info('<=== LOLOS LANGKAH CEK KE-5 (BERKAS BUKTI PDF) =====>');
            }

            $passwordDiberikan = !empty($data['password']);
            $passwordUser      = $passwordDiberikan ? $data['password'] : $this->kebijakanPassword->getPasswordAcak();

            $pesanKebijakan = $this->kebijakanPassword->cekKebijakanPassword($passwordUser, $userName);
            $this->pastikan(!$pesanKebijakan, (string) $pesanKebijakan);
            $log->info('<=== LOLOS LANGKAH CEK KE-6 (KEBIJAKAN PASSWORD) =====>');

            $wajibGanti   = $this->pengaturanKeamanan->getNilaiYaTidakPengaturanKeamanan('sandi_wajib_ganti_pertama');
            $hashPassword = Hash::make($passwordUser);
            $sekarang     = now('Asia/Jakarta');

            $log->info('<=== MULAI PROSES BUAT PRIMARY KEY =====>');
            $kdUserBaru = $this->generateKdUserBaru();
            $log->info('<=== PRIMARY KEY USER BARU: ' . $kdUserBaru . ' =====>');

            $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user) =====>');

            tbl_user::create([
                'kd_user'                 => $kdUserBaru,
                'user_name'               => $userName,
                'email'                   => $data['email'] ?? null,
                'password'                => $hashPassword,
                'wajib_ganti_password'    => $wajibGanti ? 'YA' : 'TIDAK',
                'tgl_ganti_password'      => $sekarang->toDateString(),
                'tgl_kadaluarsa_password' => $wajibGanti ? null : $this->kebijakanPassword->getTglKadaluarsaPassword(),
                'status_user'             => 'ACTIVE',
                'blokir'                  => 'TIDAK',
                'level_user_id'           => $levelId,
                'asal_akun'               => $dariKaryawan ? 'KARYAWAN' : 'MANUAL',
                'tgl_input'               => $sekarang->toDateString(),
                'waktu_input'             => $sekarang->format('H:i:s'),
            ]);

            $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user) =====>');

            $log->info('<=== MULAI PROSES BUAT RIWAYAT (RIWAYAT PASSWORD) =====>');
            $this->kebijakanPassword->createRiwayatPassword($kdUserBaru, $hashPassword, 'BUAT', $actor->user_name);
            $log->info('<=== SELESAI BUAT RIWAYAT (RIWAYAT PASSWORD) =====>');

            if ($dariKaryawan) {
                $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (master_karyawan.kd_user) =====>');
                $karyawan->update(['kd_user' => $kdUserBaru]);
                $log->info('<=== SELESAI INSERT ATAU UPDATE (master_karyawan.kd_user) =====>');

                $log->info('<=== MULAI PROSES BUAT RIWAYAT (RIWAYAT KARYAWAN AKUN_DIBUAT) =====>');

                $this->catatRiwayatKaryawan(
                    $karyawan->kd_karyawan,
                    'AKUN_DIBUAT',
                    'AKUN',
                    $kdUserBaru,
                    null,
                    ['user_name' => $userName, 'level_user_id' => $levelId],
                    $sekarang->toDateString(),
                    'Akun dibuat dari data karyawan',
                    $actor,
                );
                $log->info('<=== SELESAI BUAT RIWAYAT (RIWAYAT KARYAWAN AKUN_DIBUAT) =====>');
            }

            if ($bukti instanceof UploadedFile) {
                $folder    = 'user-bukti/' . $kdUserBaru;
                $namaFile  = Str::uuid() . '.pdf';
                $pathBukti = $folder . '/' . $namaFile;

                $log->info('<=== MULAI PROSES SIMPAN BERKAS BUKTI =====>');
                $this->pastikan(
                    $this->disk()->putFileAs($folder, $bukti, $namaFile) !== false,
                    'Berkas bukti gagal disimpan',
                    500,
                );

                $log->info('<=== MULAI PROSES BUAT PRIMARY KEY (BUKTI) =====>');
                $kdBukti = $this->nextCode(UserBukti::class, 'kd_bukti', 'BKT');

                $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user_bukti) =====>');
                UserBukti::create([
                    'kd_bukti'       => $kdBukti,
                    'kd_user'        => $kdUserBaru,
                    'nama_file_asli' => mb_substr(basename(str_replace('\\', '/', $bukti->getClientOriginalName())), 0, 255),
                    'path'           => $pathBukti,
                    'mime'           => 'application/pdf',
                    'ukuran_byte'    => (int) $bukti->getSize(),
                    'sha256'         => hash_file('sha256', $bukti->getRealPath()),
                ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());
                $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user_bukti) =====>');
            }

            return [
                'message' => 'User berhasil dibuat',
                'data'    => [
                    'user_name'            => $userName,
                    'password_sementara'   => $passwordDiberikan ? null : $passwordUser,
                    'wajib_ganti_password' => $wajibGanti,
                ],
            ];
        }, [
            'master_karyawan_kd_user_unique' => 'Karyawan ini sudah memiliki akun',
            'tbl_user_user_name_unique'      => 'User name sudah digunakan',
        ]);

        if (!$hasil['status']) {
            if ($pathBukti) {
                try {
                    $this->disk()->delete($pathBukti);
                } catch (\Throwable $e) {
                    $log->warning('Gagal membuang berkas bukti: ' . $e->getMessage());
                }
            }

            $log->error('<=== PROSES DI UserBaruService GAGAL: ' . ($hasil['message'] ?? '') . ' =====>');

            return $hasil;
        }

        $log->info('<=== PROSES SIMPAN ATAU UPDATE SELESAI (' . $hasil['data']['user_name'] . ' | OLEH ' . $actor->user_name . ') =====>');

        return $hasil;
    }
}
