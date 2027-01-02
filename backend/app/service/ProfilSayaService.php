<?php

namespace App\Service;

use App\Helper\AppLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Profil singkat milik user yang sedang login (untuk kepala dasbor Android). Hanya membaca. */
class ProfilSayaService
{
    private const MIME_GAMBAR = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
    ];

    public function __construct(
        private BerkasKaryawanService $berkas,
        private DokumenKaryawanService $dokumen,
    ) {}

    private function karyawanSaya($user)
    {
        return DB::table('master_karyawan as k')
            ->leftJoin('master_perusahaan as p', 'p.kd_perusahaan', '=', 'k.kd_perusahaan')
            ->leftJoin('master_divisi as dv', 'dv.kd_divisi', '=', 'k.kd_divisi')
            ->leftJoin('master_departemen as dp', 'dp.kd_departemen', '=', 'k.kd_departemen')
            ->leftJoin('master_jabatan as j', 'j.kd_jabatan', '=', 'k.kd_jabatan')
            ->where('k.kd_user', $user->kd_user)
            ->where('k.status', 'AKTIF')
            ->select([
                'k.kd_karyawan',
                'k.nama_lengkap',
                'k.gelar_depan',
                'k.gelar_belakang',
                'p.nama as perusahaan',
                'dv.nama_divisi as divisi',
                'dp.nama_departemen as departemen',
                'j.nama_jabatan as jabatan',
            ])
            ->first();
    }

    private function namaTampil($k): string
    {
        $nama = trim(($k->gelar_depan ? $k->gelar_depan . ' ' : '') . $k->nama_lengkap);

        return $k->gelar_belakang ? $nama . ', ' . $k->gelar_belakang : $nama;
    }

    /** Foto akun (kolom img_user di tbl_user), disimpan di disk "public". Null bila tidak ada atau filenya hilang. */
    private function fotoAkun($user): ?array
    {
        if (!$user->img_user || !$user->format_img_user) {
            return null;
        }

        $path = 'user-photos/' . $user->img_user . '.' . $user->format_img_user;

        if (!Storage::disk('public')->exists($path)) {
            return null;
        }

        return [
            'disk' => 'public',
            'path' => $path,
            'mime' => self::MIME_GAMBAR[strtolower($user->format_img_user)] ?? 'application/octet-stream',
            'nama' => basename($path),
        ];
    }

    /** Foto berkas karyawan (ukuran kecil). Null bila karyawan belum punya foto aktif. */
    private function fotoBerkas(string $kdKaryawan): ?array
    {
        $kdDokumen = $this->berkas->fotoKaryawan($kdKaryawan)['data']['kd_dokumen'] ?? null;

        if (!$kdDokumen) {
            return null;
        }

        $lokasi = $this->dokumen->lokasi($kdDokumen, 'kecil');

        return $lokasi ? ['disk' => BerkasKaryawanService::DISK] + $lokasi : null;
    }

    public function profil($user): array
    {
        $log = AppLogger::getLogger('profilSaya');
        $log->info('<=== MULAI MASUK ProfilSayaService =====>');

        $k = $this->karyawanSaya($user);
        $log->info('<=== LOLOS LANGKAH CEK KE-2 (data karyawan dibaca) =====>', ['punya_karyawan' => (bool) $k]);

        $adaFoto = $this->fotoAkun($user) !== null || ($k && $this->fotoBerkas($k->kd_karyawan) !== null);
        $log->info('<=== LOLOS LANGKAH CEK KE-3 (foto dicek) =====>', ['ada_foto' => $adaFoto]);

        return [
            'user_name'      => $user->user_name,
            'level'          => $user->level->level_user ?? null,
            'punya_karyawan' => (bool) $k,
            'nama_tampil'    => $k ? $this->namaTampil($k) : null,
            'perusahaan'     => $k->perusahaan ?? null,
            'divisi'         => $k->divisi ?? null,
            'departemen'     => $k->departemen ?? null,
            'jabatan'        => $k->jabatan ?? null,
            'ada_foto'       => $adaFoto,
        ];
    }

    public function lokasiFoto($user): ?array
    {
        $log = AppLogger::getLogger('fotoSaya');
        $log->info('<=== MULAI MASUK ProfilSayaService =====>');

        $akun = $this->fotoAkun($user);

        if ($akun) {
            $log->info('<=== LOLOS LANGKAH CEK KE-2 (foto akun img_user dipakai) =====>');
            return $akun;
        }

        $k = DB::table('master_karyawan')
            ->where('kd_user', $user->kd_user)
            ->where('status', 'AKTIF')
            ->first(['kd_karyawan']);

        if (!$k) {
            $log->warning('<=== FOTO TIDAK ADA: tidak ada img_user dan akun tidak terhubung ke karyawan =====>');
            return null;
        }

        $berkas = $this->fotoBerkas($k->kd_karyawan);

        if (!$berkas) {
            $log->warning('<=== FOTO TIDAK ADA: tidak ada img_user dan karyawan belum punya foto aktif =====>', ['kd_karyawan' => $k->kd_karyawan]);
            return null;
        }

        $log->info('<=== LOLOS LANGKAH CEK KE-3 (foto berkas karyawan dipakai) =====>');

        return $berkas;
    }
}
