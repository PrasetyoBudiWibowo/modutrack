<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\MasterKaryawan;
use App\Models\tbl_level_user;
use App\Models\tbl_user;
use App\Models\UserPermintaan;
use App\Service\Concerns\BantuanAkun;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\RunsInTransaction;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Akun manual (tanpa karyawan): dibuat sebagai permintaan berstatus MENUNGGU, baru aktif setelah
 * disetujui super admin yang BUKAN pembuatnya, dan berlaku selama jumlah hari yang diminta.
 * Status user MENUNGGU dan DITOLAK tidak bisa login (login hanya meloloskan ACTIVE).
 */
class UserPermintaanService
{
    use GeneratesAuditData, RunsInTransaction, NormalizesText, BantuanAkun;

    private const MAKS_HARI = 365;

    public function __construct(
        private KebijakanPasswordService $kebijakanPassword,
    ) {}

    private function hariIni(): Carbon
    {
        return now('Asia/Jakarta')->startOfDay();
    }

    private function pastikanSuperAdmin($actor): void
    {
        $this->pastikan((int) $actor->level_user_id === 1, 'Hanya super admin yang dapat melakukan ini', 403);
    }

    // ---------------------------------------------------------------- buat permintaan

    public function buat(array $data, $actor): array
    {
        $log = AppLogger::getLogger('BUAT-PERMINTAAN-AKUN');

        $log->info('<=== MULAI MASUK UserPermintaanService =====>');

        $pathBukti = null;

        $hasil = $this->transaksi('buatPermintaanAkun', function () use ($data, $actor, &$pathBukti, $log) {
            $data     = $this->bersihkanTeks($data, ['email'], ['alasan']);
            $userName = strtoupper(trim($data['user_name']));
            $levelId  = (int) $data['level_user_id'];
            $hari     = (int) $data['masa_berlaku_hari'];
            $bukti    = $data['bukti'] ?? null;

            $this->pastikan($levelId !== 1, 'Level super admin tidak dapat diberikan dari halaman ini');
            $this->pastikan(tbl_level_user::where('id', $levelId)->exists(), 'Level user tidak ditemukan');
            $log->info('<=== LOLOS LANGKAH CEK KE-2 (LEVEL USER) =====>');

            $this->pastikan(
                !tbl_user::whereRaw('UPPER(user_name) = ?', [$userName])->exists(),
                'User name sudah digunakan',
            );
            $log->info('<=== LOLOS LANGKAH CEK KE-3 (USER NAME BELUM DIPAKAI) =====>');

            $this->pastikan(
                DB::table('master_perusahaan')->where('kd_perusahaan', $data['kd_perusahaan'])->where('status', 'AKTIF')->exists(),
                'Perusahaan tidak ditemukan atau tidak aktif',
            );

            $penanggungJawab = MasterKaryawan::where('kd_karyawan', $data['kd_karyawan_penanggung_jawab'])
                ->where('status', 'AKTIF')
                ->where(fn($q) => $q->whereNull('status_kerja')->orWhere('status_kerja', '!=', 'KELUAR'))
                ->exists();
            $this->pastikan($penanggungJawab, 'Penanggung jawab harus karyawan yang masih aktif');
            $log->info('<=== LOLOS LANGKAH CEK KE-4 (PERUSAHAAN DAN PENANGGUNG JAWAB) =====>');

            $this->pastikan(
                !empty($data['alasan']) && mb_strlen($data['alasan']) >= 10,
                'Alasan pembuatan akun wajib diisi (minimal 10 karakter)',
            );
            $this->pastikan($hari >= 1 && $hari <= self::MAKS_HARI, 'Masa berlaku harus antara 1 dan ' . self::MAKS_HARI . ' hari');
            $log->info('<=== LOLOS LANGKAH CEK KE-5 (ALASAN DAN MASA BERLAKU) =====>');

            $this->pastikan($bukti instanceof UploadedFile, 'Berkas bukti wajib diunggah untuk akun tanpa karyawan');
            $this->periksaBukti($bukti);
            $log->info('<=== LOLOS LANGKAH CEK KE-6 (BERKAS BUKTI PDF) =====>');

            $sekarang = now('Asia/Jakarta');

            $log->info('<=== MULAI PROSES BUAT PRIMARY KEY =====>');
            $kdUser = $this->buatKdUserBaru();
            $kdPermintaan = $this->nextCode(UserPermintaan::class, 'kd_permintaan', 'PAK');
            $log->info('<=== PRIMARY KEY USER BARU: ' . $kdUser . ' | PERMINTAAN: ' . $kdPermintaan . ' =====>');

            $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user) =====>');

            // Password asli dibuat saat disetujui. Sebelum itu akun hanya memegang sandi acak yang tidak pernah ditampilkan.
            tbl_user::create([
                'kd_user'              => $kdUser,
                'user_name'            => $userName,
                'email'                => $data['email'] ?? null,
                'password'             => Hash::make(Str::random(48)),
                'wajib_ganti_password' => 'YA',
                'tgl_ganti_password'   => $sekarang->toDateString(),
                'status_user'          => 'MENUNGGU',
                'blokir'               => 'TIDAK',
                'level_user_id'        => $levelId,
                'asal_akun'            => 'MANUAL',
                'tgl_input'            => $sekarang->toDateString(),
                'waktu_input'          => $sekarang->format('H:i:s'),
            ]);

            $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user) =====>');

            $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user_permintaan) =====>');

            UserPermintaan::create([
                'kd_permintaan'                => $kdPermintaan,
                'kd_user'                      => $kdUser,
                'kd_perusahaan'                => $data['kd_perusahaan'],
                'kd_karyawan_penanggung_jawab' => $data['kd_karyawan_penanggung_jawab'],
                'alasan'                       => $data['alasan'],
                'masa_berlaku_hari'            => $hari,
                'status'                       => 'MENUNGGU',
                'dibuat_oleh_kd_user'          => $actor->kd_user,
            ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());

            $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user_permintaan) =====>');

            $pathBukti = $this->simpanBukti($bukti, $kdUser, $actor, $log);

            return [
                'message' => 'Permintaan akun berhasil dibuat dan menunggu persetujuan super admin lain',
                'data'    => [
                    'kd_permintaan' => $kdPermintaan,
                    'user_name'     => $userName,
                    'status'        => 'MENUNGGU',
                ],
            ];
        }, [
            'tbl_user_user_name_unique' => 'User name sudah digunakan',
        ]);

        if (!$hasil['status']) {
            $this->buangBerkas($pathBukti, $log);

            $log->error('<=== PROSES DI UserPermintaanService GAGAL: ' . ($hasil['message'] ?? '') . ' =====>');

            return $hasil;
        }

        $log->info('<=== PROSES SIMPAN ATAU UPDATE SELESAI (' . $hasil['data']['kd_permintaan'] . ' | OLEH ' . $actor->user_name . ') =====>');

        return $hasil;
    }

    private function buangBerkas(?string $path, $log): void
    {
        if (!$path) {
            return;
        }

        try {
            $this->diskAkun()->delete($path);
        } catch (\Throwable $e) {
            $log->warning('Gagal membuang berkas bukti: ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------- putusan

    public function setujui(string $kdPermintaan, $actor): array
    {
        $log = AppLogger::getLogger('SETUJUI-PERMINTAAN-AKUN');

        $log->info('<=== MULAI MASUK UserPermintaanService =====>');

        $hasil = $this->transaksi('setujuiPermintaanAkun', function () use ($kdPermintaan, $actor, $log) {
            $this->pastikanSuperAdmin($actor);

            $p = $this->ambilPermintaanMenunggu($kdPermintaan, $actor, $log);

            $user = tbl_user::where('kd_user', $p->kd_user)->lockForUpdate()->first();
            $this->pastikan($user && $user->status_user === 'MENUNGGU', 'Status akun tidak sesuai dengan permintaan');

            $passwordSementara = $this->kebijakanPassword->getPasswordAcak();
            $pesanKebijakan    = $this->kebijakanPassword->cekKebijakanPassword($passwordSementara, $user->user_name);
            $this->pastikan(!$pesanKebijakan, (string) $pesanKebijakan);
            $log->info('<=== LOLOS LANGKAH CEK KE-4 (KEBIJAKAN PASSWORD) =====>');

            $hashPassword = Hash::make($passwordSementara);
            $hariIni      = $this->hariIni();
            $berlakuSampai = $hariIni->copy()->addDays((int) $p->masa_berlaku_hari)->toDateString();

            $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user) =====>');

            $user->update([
                'password'                => $hashPassword,
                'wajib_ganti_password'    => 'YA',
                'tgl_ganti_password'      => $hariIni->toDateString(),
                'tgl_kadaluarsa_password' => null,
                'status_user'             => 'ACTIVE',
                'berlaku_sampai'          => $berlakuSampai,
            ]);

            $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user) =====>');

            $log->info('<=== MULAI PROSES BUAT RIWAYAT (RIWAYAT PASSWORD) =====>');
            $this->kebijakanPassword->createRiwayatPassword($user->kd_user, $hashPassword, 'BUAT', $actor->user_name);
            $log->info('<=== SELESAI BUAT RIWAYAT (RIWAYAT PASSWORD) =====>');

            $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user_permintaan) =====>');
            $this->catatPutusan($p, 'DISETUJUI', null, $actor);
            $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user_permintaan) =====>');

            return [
                'message' => 'Permintaan disetujui, akun aktif',
                'data'    => [
                    'user_name'          => $user->user_name,
                    'password_sementara' => $passwordSementara,
                    'berlaku_sampai'     => $berlakuSampai,
                ],
            ];
        });

        return $this->akhiri($hasil, 'SETUJUI', $kdPermintaan, $actor, $log);
    }

    public function tolak(string $kdPermintaan, string $catatan, $actor): array
    {
        $log = AppLogger::getLogger('TOLAK-PERMINTAAN-AKUN');

        $log->info('<=== MULAI MASUK UserPermintaanService =====>');

        $hasil = $this->transaksi('tolakPermintaanAkun', function () use ($kdPermintaan, $catatan, $actor, $log) {
            $this->pastikanSuperAdmin($actor);

            $catatan = $this->bersihkanTeks(['c' => $catatan], [], ['c'])['c'];
            $this->pastikan($catatan !== null && mb_strlen($catatan) >= 5, 'Alasan penolakan wajib diisi (minimal 5 karakter)');

            $p = $this->ambilPermintaanMenunggu($kdPermintaan, $actor, $log);

            $user = tbl_user::where('kd_user', $p->kd_user)->lockForUpdate()->first();
            $this->pastikan($user && $user->status_user === 'MENUNGGU', 'Status akun tidak sesuai dengan permintaan');

            $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user) =====>');
            $user->update(['status_user' => 'DITOLAK']);
            $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user) =====>');

            $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user_permintaan) =====>');
            $this->catatPutusan($p, 'DITOLAK', $catatan, $actor);
            $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user_permintaan) =====>');

            return ['message' => 'Permintaan ditolak', 'data' => ['user_name' => $user->user_name]];
        });

        return $this->akhiri($hasil, 'TOLAK', $kdPermintaan, $actor, $log);
    }

    private function ambilPermintaanMenunggu(string $kdPermintaan, $actor, $log): UserPermintaan
    {
        $p = UserPermintaan::where('kd_permintaan', $kdPermintaan)->lockForUpdate()->first();

        $this->pastikan($p, 'Permintaan tidak ditemukan', 404);
        $log->info('<=== LOLOS LANGKAH CEK KE-2 (PERMINTAAN DITEMUKAN: ' . $kdPermintaan . ') =====>');

        $this->pastikan($p->status === 'MENUNGGU', 'Permintaan ini sudah diputuskan');
        $this->pastikan(
            $p->dibuat_oleh_kd_user !== $actor->kd_user,
            'Permintaan tidak dapat diputuskan oleh pembuatnya sendiri. Minta super admin lain',
            403,
        );
        $log->info('<=== LOLOS LANGKAH CEK KE-3 (MASIH MENUNGGU DAN BUKAN PEMBUATNYA) =====>');

        return $p;
    }

    private function catatPutusan(UserPermintaan $p, string $status, ?string $catatan, $actor): void
    {
        $sekarang = now('Asia/Jakarta');

        $p->update([
            'status'                  => $status,
            'diputuskan_oleh_kd_user' => $actor->kd_user,
            'tgl_putusan'             => $sekarang->toDateString(),
            'waktu_putusan'           => $sekarang->format('H:i:s'),
            'catatan_putusan'         => $catatan,
        ]);
    }

    private function akhiri(array $hasil, string $aksi, string $kd, $actor, $log): array
    {
        if (!$hasil['status']) {
            $log->warning('<=== ' . $aksi . ' PERMINTAAN AKUN DITOLAK: ' . ($hasil['message'] ?? '') . ' (' . $kd . ' | OLEH ' . $actor->user_name . ') =====>');

            return $hasil;
        }

        $log->info('<=== PROSES SIMPAN ATAU UPDATE SELESAI (' . $kd . ' | OLEH ' . $actor->user_name . ') =====>');

        return $hasil;
    }

    // ---------------------------------------------------------------- masa berlaku

    /**
     * Memperpanjang masa berlaku akun manual. Akun yang nonaktif karena masa berlakunya lewat
     * diaktifkan kembali; akun yang dinonaktifkan karena alasan lain tetap nonaktif.
     */
    public function perpanjang(string $kdUser, string $sampai, $actor): array
    {
        $log = AppLogger::getLogger('PERPANJANG-AKUN');

        $log->info('<=== MULAI MASUK UserPermintaanService =====>');

        $hasil = $this->transaksi('perpanjangAkun', function () use ($kdUser, $sampai, $actor, $log) {
            $this->pastikanSuperAdmin($actor);

            $user = tbl_user::where('kd_user', $kdUser)->lockForUpdate()->first();

            $this->pastikan($user, 'User tidak ditemukan', 404);
            $this->pastikan($user->kd_user !== $actor->kd_user, 'Anda tidak dapat mengubah akun sendiri');
            $this->pastikan((int) $user->level_user_id !== 1, 'Akun super admin tidak memiliki masa berlaku');
            $this->pastikan($user->asal_akun === 'MANUAL', 'Hanya akun manual yang memiliki masa berlaku');
            $this->pastikan(in_array($user->status_user, ['ACTIVE', 'INACTIVE'], true), 'Akun ini belum disetujui atau ditolak');
            $log->info('<=== LOLOS LANGKAH CEK KE-2 (AKUN BOLEH DIPERPANJANG: ' . $user->kd_user . ') =====>');

            $hariIni = $this->hariIni();

            $this->pastikan(
                (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) && Carbon::hasFormat($sampai, 'Y-m-d'),
                'Tanggal berlaku tidak valid',
            );

            $baru = Carbon::parse($sampai, 'Asia/Jakarta')->startOfDay();

            $this->pastikan($baru->greaterThanOrEqualTo($hariIni), 'Tanggal berlaku tidak boleh sebelum hari ini');
            $this->pastikan(
                $baru->lessThanOrEqualTo($hariIni->copy()->addDays(self::MAKS_HARI)),
                'Masa berlaku maksimal ' . self::MAKS_HARI . ' hari dari hari ini',
            );
            $log->info('<=== LOLOS LANGKAH CEK KE-3 (TANGGAL BARU VALID) =====>');

            $lama = $user->berlaku_sampai ? Carbon::parse($user->berlaku_sampai, 'Asia/Jakarta')->startOfDay() : null;

            $aktifKembali = $user->status_user === 'INACTIVE' && $lama && $lama->lessThan($hariIni);

            $ubah = ['berlaku_sampai' => $baru->toDateString()];

            if ($aktifKembali) {
                $ubah['status_user'] = 'ACTIVE';
            }

            $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user) =====>');
            $user->update($ubah);
            $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user) =====>');

            return [
                'message' => $aktifKembali ? 'Masa berlaku diperpanjang dan akun diaktifkan kembali' : 'Masa berlaku diperpanjang',
                'data'    => ['berlaku_sampai' => $baru->toDateString(), 'diaktifkan_kembali' => $aktifKembali],
            ];
        });

        return $this->akhiri($hasil, 'PERPANJANG', $kdUser, $actor, $log);
    }

    /**
     * Untuk tugas harian: akun ACTIVE yang masa berlakunya sudah lewat dinonaktifkan dan sesinya diakhiri.
     *
     * @return array{dinonaktifkan:int, gagal:array<string,string>}
     */
    public function nonaktifkanKedaluwarsa(?string $hariIni = null): array
    {
        $log = AppLogger::getLogger('AKUN-KEDALUWARSA');

        $log->info('<=== MULAI PROSES AKUN-KEDALUWARSA =====>');

        $hariIni ??= $this->hariIni()->toDateString();
        $hasil   = ['dinonaktifkan' => 0, 'gagal' => []];

        $daftar = tbl_user::query()
            ->where('status_user', 'ACTIVE')
            ->whereNotNull('berlaku_sampai')
            ->where('berlaku_sampai', '<', $hariIni)
            ->where('level_user_id', '!=', 1)
            ->pluck('kd_user');

        foreach ($daftar as $kd) {
            try {
                DB::transaction(function () use ($kd, $hariIni, &$hasil, $log) {
                    $user = tbl_user::where('kd_user', $kd)->lockForUpdate()->first();

                    if (!$user || $user->status_user !== 'ACTIVE' || !$user->berlaku_sampai || $user->berlaku_sampai >= $hariIni) {
                        return;
                    }

                    $user->update(['status_user' => 'INACTIVE']);
                    $user->tokens()->delete(); // sesi berakhir saat itu juga

                    $hasil['dinonaktifkan']++;
                    $log->info('<=== AKUN KEDALUWARSA DINONAKTIFKAN: ' . $kd . ' (BERLAKU SAMPAI ' . $user->berlaku_sampai . ') =====>');
                });
            } catch (\Throwable $e) {
                $hasil['gagal'][$kd] = $e->getMessage();
                $log->error('<=== AKUN-KEDALUWARSA GAGAL (' . $kd . '): ' . $e->getMessage() . ' =====>');
            }
        }

        $log->info('<=== AKUN-KEDALUWARSA SELESAI (' . $hasil['dinonaktifkan'] . ' DINONAKTIFKAN) =====>');

        return $hasil;
    }

    // ---------------------------------------------------------------- daftar

    /**
     * Super admin melihat semua permintaan; pembuat lain hanya melihat permintaan buatannya sendiri.
     */

    public function opsi(): array
    {
        $perusahaan = DB::table('master_perusahaan')
            ->where('status', 'AKTIF')
            ->orderBy('nama')
            ->get(['kd_perusahaan', 'nama'])
            ->map(fn($p) => ['kd_perusahaan' => $p->kd_perusahaan, 'nama' => $p->nama])
            ->all();

        $karyawan = MasterKaryawan::query()
            ->where('status', 'AKTIF')
            ->where(fn($q) => $q->whereNull('status_kerja')->orWhere('status_kerja', '!=', 'KELUAR'))
            ->orderBy('nama_lengkap')
            ->limit(2000)
            ->get(['kd_karyawan', 'nomor_induk', 'nama_lengkap'])
            ->map(fn($k) => [
                'kd_karyawan'  => $k->kd_karyawan,
                'nomor_induk'  => $k->nomor_induk,
                'nama_lengkap' => $k->nama_lengkap,
            ])
            ->all();

        return [
            'status'  => true,
            'message' => 'Pilihan formulir berhasil diambil',
            'data'    => ['perusahaan' => $perusahaan, 'karyawan' => $karyawan],
        ];
    }

    public function daftar($actor, ?string $status = null): array
    {
        $superAdmin = (int) $actor->level_user_id === 1;

        $q = DB::table('tbl_user_permintaan as p')
            ->join('tbl_user as u', 'u.kd_user', '=', 'p.kd_user')
            ->leftJoin('tbl_level_user as l', 'l.id', '=', 'u.level_user_id')
            ->leftJoin('master_perusahaan as sh', 'sh.kd_perusahaan', '=', 'p.kd_perusahaan')
            ->leftJoin('master_karyawan as pj', 'pj.kd_karyawan', '=', 'p.kd_karyawan_penanggung_jawab')
            ->leftJoin('tbl_user as pembuat', 'pembuat.kd_user', '=', 'p.dibuat_oleh_kd_user')
            ->leftJoin('tbl_user as pemutus', 'pemutus.kd_user', '=', 'p.diputuskan_oleh_kd_user')
            ->select([
                'p.kd_permintaan',
                'p.kd_user',
                'p.alasan',
                'p.masa_berlaku_hari',
                'p.status',
                'p.tgl_input',
                'p.waktu_input',
                'p.tgl_putusan',
                'p.waktu_putusan',
                'p.catatan_putusan',
                'p.dibuat_oleh_kd_user',
                'u.user_name',
                'u.email',
                'u.status_user',
                'u.berlaku_sampai',
                'l.level_user',
                'sh.nama as perusahaan',
                'pj.nama_lengkap as pj_nama',
                'pj.nomor_induk as pj_nomor_induk',
                'pembuat.user_name as dibuat_oleh',
                'pemutus.user_name as diputuskan_oleh',
            ])
            ->orderByDesc('p.kd_permintaan')
            ->limit(500);

        if (!$superAdmin) {
            $q->where('p.dibuat_oleh_kd_user', $actor->kd_user);
        }

        if ($status && in_array($status, ['MENUNGGU', 'DISETUJUI', 'DITOLAK'], true)) {
            $q->where('p.status', $status);
        }

        $buktiAda = DB::table('tbl_user_bukti')->distinct()->pluck('kd_user')->flip();

        $data = $q->get()->map(fn($r) => [
            'kd_permintaan'   => $r->kd_permintaan,
            'kd_user'         => Crypt::encryptString($r->kd_user),
            'user_name'       => $r->user_name,
            'email'           => $r->email,
            'level_user'      => $r->level_user,
            'perusahaan'      => $r->perusahaan,
            'penanggung_jawab' => $r->pj_nama ? ['nama_lengkap' => $r->pj_nama, 'nomor_induk' => $r->pj_nomor_induk] : null,
            'alasan'          => $r->alasan,
            'masa_berlaku_hari' => (int) $r->masa_berlaku_hari,
            'status'          => $r->status,
            'status_user'     => $r->status_user,
            'berlaku_sampai'  => $r->berlaku_sampai,
            'dibuat_oleh'     => $r->dibuat_oleh,
            'tgl_input'       => $r->tgl_input,
            'waktu_input'     => $r->waktu_input,
            'diputuskan_oleh' => $r->diputuskan_oleh,
            'tgl_putusan'     => $r->tgl_putusan,
            'catatan_putusan' => $r->catatan_putusan,
            'punya_bukti'     => isset($buktiAda[$r->kd_user]),
            'bisa_diputuskan' => $superAdmin && $r->status === 'MENUNGGU' && $r->dibuat_oleh_kd_user !== $actor->kd_user,
        ])->all();

        return ['status' => true, 'message' => 'Data permintaan akun berhasil diambil', 'data' => $data];
    }
}
