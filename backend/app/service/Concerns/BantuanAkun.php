<?php

namespace App\Service\Concerns;

use App\Models\tbl_user;
use App\Models\UserBukti;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Dipakai bersama oleh pembuatan akun dari karyawan dan akun manual.
 * Kelas pemakai harus memakai GeneratesAuditData dan RunsInTransaction.
 */
trait BantuanAkun
{
    private const MAKS_BUKTI_BYTE = 2 * 1024 * 1024;

    private function diskAkun()
    {
        return Storage::disk('local');
    }

    private function buatKdUserBaru(): string
    {
        $prefix = 'USR-' . now('Asia/Jakarta')->format('Ym') . '-';

        $userTerakhir = tbl_user::where('kd_user', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_user', 'DESC')
            ->first();

        $nomorBaru = $userTerakhir ? intval(substr($userTerakhir->kd_user, -4)) + 1 : 0;

        return $prefix . str_pad($nomorBaru, 4, '0', STR_PAD_LEFT);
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

    /**
     * Menyimpan berkas bukti dan mencatatnya di tbl_user_bukti. Harus dipanggil di dalam transaksi.
     *
     * @return string path berkas (untuk dibuang bila transaksi gagal)
     */
    private function simpanBukti(UploadedFile $bukti, string $kdUser, $actor, $log): string
    {
        $folder   = 'user-bukti/' . $kdUser;
        $namaFile = Str::uuid() . '.pdf';
        $path     = $folder . '/' . $namaFile;

        $log->info('<=== MULAI PROSES SIMPAN BERKAS BUKTI =====>');
        $this->pastikan(
            $this->diskAkun()->putFileAs($folder, $bukti, $namaFile) !== false,
            'Berkas bukti gagal disimpan',
            500,
        );

        $log->info('<=== MULAI PROSES BUAT PRIMARY KEY (BUKTI) =====>');
        $kdBukti = $this->nextCode(UserBukti::class, 'kd_bukti', 'BKT');

        $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user_bukti) =====>');
        UserBukti::create([
            'kd_bukti'       => $kdBukti,
            'kd_user'        => $kdUser,
            'nama_file_asli' => mb_substr(basename(str_replace('\\', '/', $bukti->getClientOriginalName())), 0, 255),
            'path'           => $path,
            'mime'           => 'application/pdf',
            'ukuran_byte'    => (int) $bukti->getSize(),
            'sha256'         => hash_file('sha256', $bukti->getRealPath()),
        ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());
        $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user_bukti) =====>');

        return $path;
    }
}